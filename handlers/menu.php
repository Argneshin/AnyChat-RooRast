<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * منوی اصلی، شروع، تنظیمات ریشه.
 */

function menu_ensure_user(int $userId, ?array $from): array
{
    $row = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$userId]);
    if ($row) {
        return $row;
    }
    $now = time();
    $uname = null;
    if (!empty($from['username']) && H::validUsername((string) $from['username'])) {
        $taken = Db::one("SELECT id FROM {p}users WHERE username = ? LIMIT 1", [$from['username']]);
        if (!$taken) {
            $uname = (string) $from['username'];
        }
    }
    $display = trim((string) (($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? '')));
    Db::run(
        "INSERT INTO {p}users (id, uid, username, display_name, is_admin, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$userId, H::uid8(), $uname, mb_substr($display, 0, 64), H::isAdmin($userId) ? 1 : 0, $now, $now]
    );
    $row = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$userId]);
    // لینک اصلی
    $slug = H::randomSlug(8);
    Db::run(
        "INSERT IGNORE INTO {p}links (user_id, slug, is_primary, created_at) VALUES (?, ?, 1, ?)",
        [$userId, $slug, $now]
    );
    return $row ?: ['id' => $userId, 'uid' => H::uid8(), 'lang' => null];
}

function menu_send_main(int $chatId, array $user): void
{
    $text = '✨ ' . UI::t('bot_name', $user) . "\n\n" . UI::t('welcome', $user);
    // Sponsor/ad placement
    $adText = H::setting('sponsor_ad_text', '');
    $adLink = H::setting('sponsor_ad_link', '');
    if ($adText !== '') {
        $text .= "\n\n📢 " . $adText;
        if ($adLink !== '') {
            $text .= "\n" . $adLink;
        }
    }
    Telegram::send($chatId, $text, [
        'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
}

function menu_handle_start(array $user, string $payload): void
{
    $chatId = (int) $user['id'];
    // Language selection on first start
    if (empty($user['lang']) || $user['lang'] === '') {
        $kb = ['inline_keyboard' => [
            [['text' => '🇮🇷 فارسی', 'callback_data' => 'cb:lang:fa', 'style' => 'primary'], ['text' => '🇬🇧 English', 'callback_data' => 'cb:lang:en', 'style' => 'primary']],
        ]];
        Telegram::send($chatId, "🌐 زبان خود را انتخاب کنید / Choose your language:", [
            'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
        ]);
        return;
    }
    // Admin users skip sleep check (admin defined in config, not DB column)
    if (!H::isAdmin($chatId)) {
        // حالت خواب برای کاربران معمولی
        $sleep = sleep_check_user($chatId);
        if ($sleep) {
            Telegram::send($chatId, $sleep);
            return;
        }
    }
    // Sponsor channel verification
    $sponsorChannel = H::setting('sponsor_channel', '');
    if ($sponsorChannel !== '') {
        $isMember = H::checkChannelMembership($chatId, $sponsorChannel);
        if (!$isMember) {
            $kb = ['inline_keyboard' => [
                [['text' => '📢 عضویت در کانال اسپانسر', 'url' => 'https://t.me/' . ltrim($sponsorChannel, '@'), 'style' => 'primary']],
                [['text' => '✅ عضو شدم', 'callback_data' => 'cb:sponsor:verify', 'style' => 'success']],
            ]];
            Telegram::send($chatId, "📢 برای استفاده از ربات، ابتدا در کانال اسپانسر عضو شوید:", [
                'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
            ]);
            return;
        }
    }
    if ($payload !== '') {
        if ($payload === 'start') {
            stranger_matching_start($user);
            return;
        }
        if (H::validSlug($payload)) {
            msg_handle_incoming_link($user, $payload);
            return;
        }
    }
    menu_send_main($chatId, $user);
}

function menu_handle_text(array $user, string $text): bool
{
    $t = trim($text);
    if ($t === UI::t('menu_link', $user)) {
        menu_send_link($user);
        return true;
    }
    if ($t === '💟 پیام به مخاطب خاص') {
        msg_to_specific($user);
        return true;
    }
    if ($t === 'منو به یه ناشناس وصل کن') {
        stranger_matching_start($user);
        return true;
    }
    if ($t === '📨 نجوا') {
        whisper_start($user);
        return true;
    }
    if ($t === UI::t('menu_chats', $user)) {
        chats_list($user);
        return true;
    }
    if ($t === UI::t('menu_settings', $user)) {
        settings_open($user);
        return true;
    }
    if ($t === UI::t('menu_shortcuts', $user)) {
        shortcuts_show($user);
        return true;
    }
    if ($t === UI::t('menu_help', $user)) {
        help_show($user);
        return true;
    }
    if ($t === UI::t('menu_support', $user)) {
        support_show($user);
        return true;
    }
    if ($t === '🛡 پنل مدیریت' && H::isAdmin((int) $user['id'])) {
        admin_panel($user);
        return true;
    }
    if ($t === UI::t('back', $user)) {
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [(int) $user['id']]);
        menu_send_main((int) $user['id'], $user);
        return true;
    }
    return false;
}

function stranger_matching_start(array $user, bool $offerReconnect = true): void
{
    $chatId = (int) $user['id'];
    // Check if already in a session
    $session = Db::one(
        "SELECT * FROM {p}stranger_sessions WHERE (user1 = ? OR user2 = ?) AND status = 'active' LIMIT 1",
        [$chatId, $chatId]
    );
    if ($session) {
        Telegram::send($chatId, '💬 شما در حال حاضر در یک گفتگوی ناشناس هستید. برای پایان، «پایان» بفرست.', [
            'reply_markup' => json_encode(['keyboard' => [[['text' => 'پایان']]], 'resize_keyboard' => true], JSON_UNESCAPED_UNICODE),
        ]);
        Db::run("UPDATE {p}users SET state = 'stranger_chat' WHERE id = ?", [$chatId]);
        return;
    }
    // حفظ ارتباط: reconnect to last partner if available and idle
    $lastPartner = (int) ($user['last_stranger_partner'] ?? 0);
    if ($offerReconnect && $lastPartner > 0 && $lastPartner !== $chatId) {
        $lastSession = Db::one(
            "SELECT * FROM {p}stranger_sessions WHERE ((user1 = ? AND user2 = ?) OR (user1 = ? AND user2 = ?)) AND status = 'ended' ORDER BY ended_at DESC LIMIT 1",
            [$chatId, $lastPartner, $lastPartner, $chatId]
        );
        $recent = $lastSession && (int) ($lastSession['ended_at'] ?? 0) > time() - 1800;
        $partnerActive = Db::one("SELECT id FROM {p}stranger_sessions WHERE (user1 = ? OR user2 = ?) AND status = 'active' LIMIT 1", [$lastPartner, $lastPartner]);
        $partnerVisible = (int) (Db::value("SELECT stranger_visible FROM {p}users WHERE id = ? LIMIT 1", [$lastPartner]) ?? 0);
        $partnerGender = (string) (Db::value("SELECT gender FROM {p}users WHERE id = ? LIMIT 1", [$lastPartner]) ?? '');
        $curGender = (string) ($user['gender'] ?? '');
        $genderOk = ($curGender === '' || $curGender === 'unknown' || $partnerGender === '' || $partnerGender === 'unknown' || $curGender === $partnerGender);
        if ($recent && !$partnerActive && $partnerVisible === 1 && $genderOk) {
            $kb = ['inline_keyboard' => [
                [['text' => '🔗 اتصال مجدد', 'callback_data' => 'cb:stranger:reconnect:' . $lastPartner, 'style' => 'primary']],
                [['text' => '❌ ناشناس جدید', 'callback_data' => 'cb:stranger:new', 'style' => 'primary']],
            ]];
            Telegram::send($chatId, 'شما یک گفتگوی قبلی با یک ناشناس دارید. می‌خواهید دوباره وصل شوید؟', [
                'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
            ]);
            Db::run("UPDATE {p}users SET state = 'stranger_reconnect', state_data = ? WHERE id = ?", [(string) $lastPartner, $chatId]);
            return;
        }
    }
    $visible = (int) ($user['stranger_visible'] ?? 1);
    if ($visible === 1) {
        Db::run("INSERT INTO {p}stranger_queue (user_id, gender_filter, joined_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE gender_filter = VALUES(gender_filter), joined_at = VALUES(joined_at)", [$chatId, $user['gender'] ?? null, time()]);
    }
    // Remove invisible/stale partners from queue
    $stale = Db::all("SELECT user_id FROM {p}stranger_queue");
    foreach ($stale as $s) {
        $uid = (int) $s['user_id'];
        $vis = (int) (Db::value("SELECT stranger_visible FROM {p}users WHERE id = ? LIMIT 1", [$uid]) ?? 0);
        if ($vis !== 1) {
            Db::run("DELETE FROM {p}stranger_queue WHERE user_id = ?", [$uid]);
        }
    }
    // Try to match (gender filtering: skip users whose gender_filter excludes current user)
    $partner = Db::one(
        "SELECT q.* FROM {p}stranger_queue q
         JOIN {p}users u ON u.id = q.user_id
         WHERE q.user_id <> ? AND u.stranger_visible = 1
           AND (q.gender_filter IS NULL OR q.gender_filter = ? OR ? IS NULL)
         ORDER BY q.joined_at ASC LIMIT 1",
        [$chatId, $user['gender'] ?? null, $user['gender'] ?? null]
    );
    if ($partner) {
        $partnerId = (int) $partner['user_id'];
        // Create session
        Db::run("INSERT INTO {p}stranger_sessions (user1, user2, status, created_at) VALUES (?, ?, 'active', ?)", [$chatId, $partnerId, time()]);
        // Remove from queue
        Db::run("DELETE FROM {p}stranger_queue WHERE user_id IN (?, ?)", [$chatId, $partnerId]);
        // Notify both
        $kb = ['keyboard' => [[['text' => 'پایان']]], 'resize_keyboard' => true];
        Telegram::send($chatId, '🔗 به یک ناشناس وصل شدید! پیام بفرست. برای پایان «پایان» بفرست.', [
            'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
        ]);
        Telegram::send($partnerId, '🔗 به یک ناشناس وصل شدید! پیام بفرست. برای پایان «پایان» بفرست.', [
            'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
        ]);
        Db::run("UPDATE {p}users SET state = 'stranger_chat', last_stranger_partner = CASE WHEN id = ? THEN ? ELSE ? END WHERE id IN (?, ?)", [$chatId, $partnerId, $chatId, $chatId, $partnerId]);
        // store last partner for both
        Db::run("UPDATE {p}users SET last_stranger_partner = ? WHERE id = ?", [$partnerId, $chatId]);
        Db::run("UPDATE {p}users SET last_stranger_partner = ? WHERE id = ?", [$chatId, $partnerId]);
    } else {
        if ($visible === 0) {
            Telegram::send($chatId, '❌ شما در حالت غیرقابل پیدا شدن هستید و هیچ ناشناسی یافت نشد.', [
                'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            return;
        }
        Telegram::send($chatId, '⏳ در انتظار یک ناشناس... وقتی کسی پیدا شد به شما اطلاع می‌دهیم.', [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        Db::run("UPDATE {p}users SET state = 'stranger_waiting' WHERE id = ?", [$chatId]);
    }
}

function stranger_reconnect_to(array $user, int $partnerId): void
{
    $chatId = (int) $user['id'];
    if ($partnerId <= 0 || $partnerId === $chatId) {
        stranger_matching_start($user, false);
        return;
    }
    $partnerActive = Db::one("SELECT id FROM {p}stranger_sessions WHERE (user1 = ? OR user2 = ?) AND status = 'active' LIMIT 1", [$partnerId, $partnerId]);
    $partnerVisible = (int) (Db::value("SELECT stranger_visible FROM {p}users WHERE id = ? LIMIT 1", [$partnerId]) ?? 0);
    if ($partnerActive || $partnerVisible !== 1) {
        Telegram::send($chatId, '❌ ناشناس قبلی در دسترس نیست. در حال جستجوی ناشناس جدید...', [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        stranger_matching_start($user, false);
        return;
    }
    Db::run("INSERT INTO {p}stranger_sessions (user1, user2, status, created_at) VALUES (?, ?, 'active', ?)", [$chatId, $partnerId, time()]);
    Db::run("DELETE FROM {p}stranger_queue WHERE user_id IN (?, ?)", [$chatId, $partnerId]);
    $kb = ['keyboard' => [[['text' => 'پایان']]], 'resize_keyboard' => true];
    Telegram::send($chatId, '🔗 دوباره به ناشناس قبلی وصل شدید! پیام بفرست. برای پایان «پایان» بفرست.', [
        'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
    ]);
    Telegram::send($partnerId, '🔗 دوباره به ناشناس قبلی وصل شدید! پیام بفرست. برای پایان «پایان» بفرست.', [
        'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
    ]);
    Db::run("UPDATE {p}users SET state = 'stranger_chat', last_stranger_partner = ? WHERE id = ?", [$partnerId, $chatId]);
    Db::run("UPDATE {p}users SET state = 'stranger_chat', last_stranger_partner = ? WHERE id = ?", [$chatId, $partnerId]);
    Db::run("UPDATE {p}users SET state_data = NULL WHERE id = ?", [$chatId]);
}

function menu_send_link(array $user): void
{
    $bot = (string) (H::$cfg['bot']['username'] ?? '');
    $links = Db::all("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC", [(int) $user['id']]);
    if (!$links) {
        $now = time();
        $slug = H::randomSlug(8);
        Db::run("INSERT INTO {p}links (user_id, slug, is_primary, created_at) VALUES (?, ?, 1, ?)", [(int) $user['id'], $slug, $now]);
        $links = Db::all("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC", [(int) $user['id']]);
    }
    $primary = $links[0];
    foreach ($links as $l) {
        if ((int) ($l['is_primary'] ?? 0) === 1) { $primary = $l; break; }
    }
    $chatId = (int) $user['id'];
    $slug = (string) $primary['slug'];
    $linkUrl = 'https://t.me/' . $bot . '?start=' . $slug;
    $lines = ['🔗 لینک ناشناس من (لینک اصلی):', $linkUrl];
    $kbRows = [];
    $kbRows[] = [['text' => 'اشتراک گذاری لینک ناشناس من', 'url' => 'https://t.me/share/url?url=' . urlencode($linkUrl), 'style' => 'primary']];
    $kbRows[] = [['text' => '⚙️ مدیریت لینک‌های من', 'callback_data' => 'cb:set:links', 'style' => 'primary']];
    // Sponsor/ad placement
    $adText = H::setting('sponsor_ad_text', '');
    $adLink = H::setting('sponsor_ad_link', '');
    if ($adText !== '') {
        $lines[] = '';
        $lines[] = '📢 ' . $adText;
        if ($adLink !== '') {
            $lines[] = $adLink;
        }
    }
    Telegram::send($chatId, implode("\n", $lines), [
        'reply_markup' => json_encode(['inline_keyboard' => $kbRows], JSON_UNESCAPED_UNICODE),
    ]);
}

function settings_open(array $user): void
{
    $chatId = (int) $user['id'];
    Telegram::send($chatId, UI::t('settings_title', $user), [
        'reply_markup' => json_encode(UI::settings($user), JSON_UNESCAPED_UNICODE),
    ]);
}

function settings_close(array $user): void
{
    $chatId = (int) $user['id'];
    Telegram::send($chatId, '✅ ' . UI::t('done', $user), [
        'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
}

function shortcuts_show(array $user): void
{
    $chatId = (int) $user['id'];
    $text = UI::t('shortcuts_title', $user) . "\n" . UI::t('shortcuts_hint', $user) . "\n\n";
    $text .= "• @Argneshin\n• https://t.me/DevParsi";
    Telegram::send($chatId, $text);
}

function help_show(array $user): void
{
    $chatId = (int) $user['id'];
    Telegram::send($chatId, UI::t('help_title', $user) . "\n\n" . UI::t('help_text', $user), [
        'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
}

function support_show(array $user): void
{
    $chatId = (int) $user['id'];
    Telegram::send($chatId, "🆘 پشتیبانی\n\nبرای ارتباط با تیم: @Argneshin", [
        'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
}

function sleep_check_user(int $userId): ?string
{
    $u = Db::one("SELECT sleep_until FROM {p}users WHERE id = ? LIMIT 1", [$userId]);
    if ($u && !empty($u['sleep_until']) && (int) $u['sleep_until'] > time()) {
        return '🌙 حالت خواب فعال است.';
    }
    return null;
}

function sleep_check_link(array $link): ?string
{
    if ((int) $link['sleep_on'] !== 1) {
        return null;
    }
    $now = date('H:i');
    $from = (string) ($link['sleep_from'] ?? '');
    $to   = (string) ($link['sleep_to'] ?? '');
    $inRange = true;
    if ($from !== '' && $to !== '') {
        if ($from < $to) {
            $inRange = ($now >= $from && $now <= $to);
        } else {
            $inRange = ($now >= $from || $now <= $to);
        }
    }
    if ($inRange) {
        $text = (string) ($link['sleep_text'] ?? '');
        if ($text === '') {
            $text = '🌙 این لینک در حالت خواب است.';
        }
        return $text;
    }
    return null;
}

function msg_handle_incoming_link(array $user, string $slug): void
{
    $chatId = (int) $user['id'];
    $link = Db::one("SELECT * FROM {p}links WHERE slug = ? LIMIT 1", [$slug]);
    if (!$link) {
        Telegram::send($chatId, UI::t('not_found', $user));
        return;
    }
    $owner = (int) $link['user_id'];
    if ($owner === $chatId) {
        Telegram::send($chatId, 'این لینک متعلق به توست.');
        return;
    }
    // بلاک
    $blk = Db::one("SELECT id FROM {p}blocks WHERE user_id = ? AND blocked_id = ? LIMIT 1", [$owner, $chatId]);
    if ($blk) {
        Telegram::send($chatId, '⛔️ بلاک شده‌ای.');
        return;
    }
    // غیرفعال
    if ((int) ($link['is_active'] ?? 1) !== 1) {
        Telegram::send($chatId, '⛔️ این لینک غیرفعال است.');
        return;
    }
    // خواب
    $sleep = sleep_check_link($link);
    if ($sleep) {
        Telegram::send($chatId, $sleep);
        return;
    }
    // فرستنده: ذخیره state برای ارسال
    Db::run(
        "UPDATE {p}users SET state = ?, state_data = ? WHERE id = ?",
        ['send_to_link', (string) $link['id'], $chatId]
    );
    $welcome = (int) $link['welcome_on'] === 1 ? (string) ($link['welcome_text'] ?? '') : '';
    if ($welcome === '') {
        $welcome = "سلام 👋\nپیامت را بنویس. ناشناس به دست صاحب لینک می‌رسد.";
    }
    // Sponsor/ad placement
    $adText = H::setting('sponsor_ad_text', '');
    if ($adText !== '') {
        $welcome .= "\n\n📢 " . $adText;
        $adLink = H::setting('sponsor_ad_link', '');
        if ($adLink !== '') {
            $welcome .= "\n" . $adLink;
        }
    }
    $kb = ['keyboard' => [[['text' => UI::t('back', $user)]]], 'resize_keyboard' => true];
    Telegram::send($chatId, $welcome, [
        'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
    ]);
}

function msg_deliver(array $link, array $sender, string $text, array $media = []): int
{
    $owner = (int) $link['user_id'];
    $linkId = (int) $link['id'];
    $senderId = (int) $sender['id'];
    // فیلتر پیشرفته
    if ((int) $link['filter_on'] === 1) {
        $words = explode(',', (string) H::setting('filter_words', ''));
        foreach ($words as $w) {
            $w = trim($w);
            if ($w !== '' && mb_stripos($text, $w) !== false) {
                Telegram::send($senderId, '🚫 پیام فیلتر شد.');
                return 0;
            }
        }
    }
    // ضد اسپم
    if ((int) $link['spam_on'] === 1) {
        $hash = hash('sha256', mb_strtolower(trim($text)));
        $window = (int) (H::$cfg['limits']['spam_window'] ?? 300);
        $count = (int) Db::value(
            "SELECT COUNT(*) FROM {p}spam WHERE user_id = ? AND hash = ? AND created_at > ?",
            [$senderId, $hash, time() - $window]
        );
        if ($count >= (int) (H::$cfg['limits']['spam_count'] ?? 5)) {
            $until = time() + (int) (H::$cfg['limits']['spam_block_minutes'] ?? 30) * 60;
            Db::run("UPDATE {p}users SET is_banned = 1, ban_until = ? WHERE id = ?", [$until, $senderId]);
            Telegram::send($senderId, '⛔️ به دلیل ارسال پیام تکراری موقتا بلاک شدی.');
            return 0;
        }
        Db::run("INSERT INTO {p}spam (user_id, hash, created_at) VALUES (?, ?, ?)", [$senderId, $hash, time()]);
    }
    $msgId = Db::insert(
        "INSERT INTO {p}messages (link_id, from_id, to_id, body, media, media_type, media_file_id, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $linkId, $senderId, $owner,
            $text,
            $media ? json_encode($media, JSON_UNESCAPED_UNICODE) : null,
            $media['type'] ?? null,
            $media['file_id'] ?? null,
            time(),
        ]
    );
    // ارسال به صاحب
    $source = (int) $link['seen_tick'] === 1 ? ' (شناسه: ' . $msgId . ')' : '';
    $ownerUser = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$owner]);
    $tag = ((int) ($ownerUser['tagging_on'] ?? 0) === 1) ? "🏷 " : '';
    $caption = $tag . "💬 <b>پیام جدید</b>" . $source;
    if ($text !== '' && $text !== '[media]') {
        $caption .= "\n\n" . H::e($text);
    }
    $safe = (int) $link['safe_mode'] === 1;
    $extra = [
        'reply_markup' => json_encode(UI::messageActions($msgId, ['id' => $owner, 'lang' => 'fa']), JSON_UNESCAPED_UNICODE),
    ];
    if ($safe) {
        $extra['protect_content'] = true;
    }
    $mediaType = (string) ($media['type'] ?? '');
    $fileId = (string) ($media['file_id'] ?? '');
    $sent = 0;
    if ($fileId !== '' && $mediaType !== '') {
        $cap = mb_substr($caption, 0, 1024);
        switch ($mediaType) {
            case 'photo':
                $sent = Telegram::sendPhoto($owner, $fileId, $cap, $extra);
                break;
            case 'video':
                $sent = Telegram::sendVideo($owner, $fileId, $cap, $extra);
                break;
            case 'document':
                $sent = Telegram::sendDocument($owner, $fileId, $cap, $extra);
                break;
            case 'voice':
                $sent = Telegram::sendVoice($owner, $fileId, $cap, $extra);
                break;
            case 'audio':
                $sent = Telegram::sendAudio($owner, $fileId, $cap, $extra);
                break;
            case 'sticker':
                $sent = Telegram::sendSticker($owner, $fileId, $extra);
                if ($caption !== '') {
                    Telegram::send($owner, $caption, $extra);
                }
                break;
            case 'animation':
                $sent = Telegram::sendAnimation($owner, $fileId, $cap, $extra);
                break;
            default:
                $sent = Telegram::send($owner, $caption, $extra);
        }
        if ($sent <= 0 && $caption !== '') {
            Telegram::send($owner, $caption, $extra);
        }
        if (mb_strlen($caption) > 1024 && $text !== '' && $text !== '[media]') {
            Telegram::send($owner, H::e(mb_substr($text, 1024)), $safe ? ['protect_content' => true] : []);
        }
    } else {
        $sent = Telegram::send($owner, $caption, $extra);
        if ($sent <= 0) {
            Telegram::send($owner, $caption);
        }
    }
    // کانال‌های متصل
    $channels = Db::all("SELECT * FROM {p}channels WHERE user_id = ?", [$owner]);
    foreach ($channels as $ch) {
        $channelExtra = $safe ? ['protect_content' => true] : [];
        if ($fileId !== '' && $mediaType !== '') {
            $cap = mb_substr($caption, 0, 1024);
            switch ($mediaType) {
                case 'photo': Telegram::sendPhoto((int) $ch['chat_id'], $fileId, $cap, $channelExtra); break;
                case 'video': Telegram::sendVideo((int) $ch['chat_id'], $fileId, $cap, $channelExtra); break;
                case 'document': Telegram::sendDocument((int) $ch['chat_id'], $fileId, $cap, $channelExtra); break;
                case 'voice': Telegram::sendVoice((int) $ch['chat_id'], $fileId, $cap, $channelExtra); break;
                case 'audio': Telegram::sendAudio((int) $ch['chat_id'], $fileId, $cap, $channelExtra); break;
                case 'animation': Telegram::sendAnimation((int) $ch['chat_id'], $fileId, $cap, $channelExtra); break;
                default: Telegram::send((int) $ch['chat_id'], $caption, $channelExtra);
            }
        } else {
            Telegram::send((int) $ch['chat_id'], "💬 پیام جدید برای " . H::e((string) $link['slug']) . "\n\n" . H::e($text), $channelExtra);
        }
    }
    H::log($senderId, 'message_sent', ['link' => $linkId, 'to' => $owner, 'msg' => $msgId]);
    return $msgId;
}

function chats_list(array $user): void
{
    $chatId = (int) $user['id'];
    $rows = Db::all(
        "SELECT m.*, u.display_name, u.username, u.uid
         FROM {p}messages m
         LEFT JOIN {p}users u ON u.id = m.from_id
         WHERE m.to_id = ? OR m.from_id = ?
         ORDER BY m.id DESC LIMIT 30",
        [$chatId, $chatId]
    );
    if (!$rows) {
        Telegram::send($chatId, UI::t('chats_empty', $user));
        return;
    }
    $seen = [];
    $lines = ["💬 گفتگوهای اخیر:"];
    foreach ($rows as $r) {
        $other = (int) $r['from_id'] === $chatId ? (int) $r['to_id'] : (int) $r['from_id'];
        if (isset($seen[$other])) {
            continue;
        }
        $seen[$other] = true;
        $uid = (string) ($r['uid'] ?? '');
        $lines[] = "• ناشناس" . ($uid !== '' ? " (" . H::e($uid) . ")" : "") . " — " . H::e(mb_substr((string) $r['body'], 0, 40));
    }
    Telegram::send($chatId, implode("\n", $lines));
}

function msg_reply(array $user, int $msgId, string $text): void
{
    $chatId = (int) $user['id'];
    $msg = Db::one("SELECT * FROM {p}messages WHERE id = ? LIMIT 1", [$msgId]);
    if (!$msg) {
        Telegram::send($chatId, UI::t('not_found', $user));
        return;
    }
    if ((int) $msg['to_id'] !== $chatId) {
        Telegram::send($chatId, UI::t('admin_only', $user));
        return;
    }
    $text = trim($text);
    if ($text === '') {
        Telegram::send($chatId, UI::t('invalid', $user));
        return;
    }
    $from = (int) $msg['from_id'];
    $newId = Db::insert(
        "INSERT INTO {p}messages (from_id, to_id, body, reply_to, created_at) VALUES (?, ?, ?, ?, ?)",
        [$chatId, $from, $text, $msgId, time()]
    );
    Db::run("UPDATE {p}messages SET seen = 1 WHERE id = ?", [$msgId]);
    $kb = UI::messageActions($newId, ['id' => $from, 'lang' => 'fa'], true);
    Telegram::send($from, "↩️ <b>پاسخ</b>\n\n" . H::e($text), [
        'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
    ]);
    Telegram::send($chatId, UI::t('saved', $user));
}

function msg_react(array $user, int $msgId, string $emoji): void
{
    $chatId = (int) $user['id'];
    $msg = Db::one("SELECT * FROM {p}messages WHERE id = ? LIMIT 1", [$msgId]);
    if (!$msg || ((int) $msg['from_id'] !== $chatId && (int) $msg['to_id'] !== $chatId && !H::isAdmin($chatId))) {
        Telegram::answer('', UI::t('not_found', $user), true);
        return;
    }
    $allowed = ['👍', '👎', '❤️', '😂', '😮', '😢', '🔥', '🎉'];
    if (!in_array($emoji, $allowed, true)) {
        Telegram::answer('', UI::t('invalid', $user), true);
        return;
    }
    Db::run("UPDATE {p}messages SET reaction = ? WHERE id = ?", [$emoji, $msgId]);
    // ارسال ری‌اکشن به هر دو طرف
    $from = (int) $msg['from_id'];
    $to   = (int) $msg['to_id'];
    foreach ([$from, $to] as $uid) {
        Telegram::send($uid, "🔔 ری‌اکشن " . $emoji . " روی پیام #" . $msgId);
    }
    Telegram::answer('', $emoji);
}

function msg_block(array $user, int $msgId): void
{
    $chatId = (int) $user['id'];
    $msg = Db::one("SELECT * FROM {p}messages WHERE id = ? LIMIT 1", [$msgId]);
    if (!$msg || (int) $msg['to_id'] !== $chatId) {
        Telegram::send($chatId, UI::t('admin_only', $user));
        return;
    }
    $other = (int) $msg['from_id'];
    Db::run("INSERT IGNORE INTO {p}blocks (user_id, blocked_id, created_at) VALUES (?, ?, ?)", [$chatId, $other, time()]);
    Telegram::send($chatId, UI::t('blocked', $user));
    H::log($chatId, 'block', ['blocked' => $other]);
}

function msg_report(array $user, int $msgId, ?string $reason = null): void
{
    $chatId = (int) $user['id'];
    $msg = Db::one("SELECT * FROM {p}messages WHERE id = ? LIMIT 1", [$msgId]);
    if (!$msg || ((int) $msg['from_id'] !== $chatId && (int) $msg['to_id'] !== $chatId && !H::isAdmin($chatId))) {
        Telegram::send($chatId, UI::t('not_found', $user));
        return;
    }
    if ($reason === null) {
        Db::run("UPDATE {p}users SET state = ?, state_data = ? WHERE id = ?", ['report_reason', (string) $msgId, $chatId]);
        Telegram::send($chatId, UI::t('report_prompt', $user), [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        return;
    }
    $reason = trim($reason);
    if ($reason === '') {
        Telegram::send($chatId, UI::t('invalid', $user));
        return;
    }
    Db::insert(
        "INSERT INTO {p}reports (reporter_id, message_id, reason, created_at) VALUES (?, ?, ?, ?)",
        [$chatId, $msgId, mb_substr($reason, 0, 255), time()]
    );
    $admins = H::$cfg['admin']['ids'] ?? [];
    foreach ($admins as $aid) {
        Telegram::send((int) $aid, "🚩 گزارش جدید\nپیام #" . $msgId . "\nدلیل: " . H::e($reason));
    }
    $rc = trim((string) H::setting('report_channel', ''));
    if ($rc !== '') {
        Telegram::call('sendMessage', [
            'chat_id'    => $rc,
            'text'       => "🚩 گزارش جدید\nپیام #" . $msgId . "\nدلیل: " . H::e($reason),
            'parse_mode' => 'HTML',
        ]);
    }
    Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
    Telegram::send($chatId, UI::t('reported', $user), [
        'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
    H::log($chatId, 'report', ['msg' => $msgId]);
}

function msg_resend(array $user, int $msgId): void
{
    $chatId = (int) $user['id'];
    $msg = Db::one("SELECT * FROM {p}messages WHERE id = ? LIMIT 1", [$msgId]);
    if (!$msg || (int) $msg['to_id'] !== $chatId) {
        Telegram::send($chatId, UI::t('admin_only', $user));
        return;
    }
    $cooldown = (int) (H::$cfg['limits']['resend_cooldown'] ?? 30);
    $last = (int) Db::value("SELECT created_at FROM {p}messages WHERE reply_to = ? ORDER BY id DESC LIMIT 1", [$msgId]);
    if ($last && time() - $last < $cooldown) {
        Telegram::send($chatId, UI::t('spam_wait', $user));
        return;
    }
    // ارسال دوباره به فرستنده اصلی
    $from = (int) $msg['from_id'];
    Telegram::send($from, "🔄 <b>پیام دوباره</b>\n\n" . H::e((string) $msg['body']));
    H::log($chatId, 'resend', ['msg' => $msgId]);
    Telegram::send($chatId, UI::t('done', $user));
}
