<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

function settings_handle_callback(array $user, string $sub): void
{
    $chatId = (int) $user['id'];
    $t = fn(string $k) => UI::t($k, $user);
    // Gender selection
    if (strpos($sub, 'gender:') === 0) {
        $gender = substr($sub, strlen('gender:'));
        if (in_array($gender, ['male', 'female', 'unknown'], true)) {
            Db::run("UPDATE {p}users SET gender = ? WHERE id = ?", [$gender, $chatId]);
            Telegram::answer('', '✅ ذخیره شد.');
            $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$chatId]) ?: $user;
            settings_open($user);
        }
        return;
    }
    if (strpos($sub, 'cat_') === 0) {
        Telegram::send($chatId, UI::t('settings_title', $user), [
            'reply_markup' => json_encode(UI::settingsCategory($sub, $user), JSON_UNESCAPED_UNICODE),
        ]);
        return;
    }
    if ($sub === 'settings') {
        settings_open($user);
        return;
    }
    switch ($sub) {
        case 'links':
            links_list($user);
            break;
        case 'name':
            Db::run("UPDATE {p}users SET state = 'set_display_name', state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, UI::t('name_prompt', $user), [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'lang':
            $kb = ['inline_keyboard' => [
                [['text' => '🇮🇷 فارسی', 'callback_data' => 'cb:lang:fa', 'style' => 'primary'], ['text' => '🇬🇧 English', 'callback_data' => 'cb:lang:en', 'style' => 'primary']],
            ]];
            Telegram::send($chatId, "🌐 زبان خود را انتخاب کنید / Choose your language:", [
                'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'dup':
            $u = Db::one("SELECT state_data FROM {p}users WHERE id = ? LIMIT 1", [$chatId]);
            $on = !empty($u['state_data']) && $u['state_data'] === 'dup_on';
            $new = $on ? 'dup_off' : 'dup_on';
            Db::run("UPDATE {p}users SET state_data = ? WHERE id = ?", [$new, $chatId]);
            Telegram::send($chatId, $on ? '🔴 جلوگیری از پیام تکراری خاموش شد.' : '🟢 جلوگیری از پیام تکراری روشن شد.');
            break;
        case 'welcome':
            Db::run("UPDATE {p}users SET state = 'set_welcome_global', state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, UI::t('welcome_prompt', $user), [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'blocks':
            blocks_show($user);
            break;
        case 'stats':
            stats_show($user);
            break;
        case 'channels':
            channels_show($user);
            break;
        case 'plaques':
            plaques_show($user);
            break;
        case 'tagging':
            $new = ((int) ($user['tagging_on'] ?? 0) === 1) ? 0 : 1;
            Db::run("UPDATE {p}users SET tagging_on = ? WHERE id = ?", [$new, $chatId]);
            Telegram::answer('', UI::t('saved', $user));
            $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$chatId]) ?: $user;
            settings_open($user);
            break;
        case 'hide_name':
            $new = ((int) ($user['hide_name'] ?? 0) === 1) ? 0 : 1;
            Db::run("UPDATE {p}users SET hide_name = ? WHERE id = ?", [$new, $chatId]);
            Telegram::answer('', UI::t('saved', $user));
            $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$chatId]) ?: $user;
            settings_open($user);
            break;
        case 'delivery':
            $link = Db::one("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1", [$chatId]);
            if ($link) {
                $new = (($link['delivery_mode'] ?? 'direct') === 'direct') ? 'button' : 'direct';
                Db::run("UPDATE {p}links SET delivery_mode = ? WHERE user_id = ?", [$new, $chatId]);
                                Telegram::answer('', '📩 نحوه دریافت: ' . ($new === 'button' ? 'با دکمه مشاهده' : 'مستقیم'));
                $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$chatId]) ?: $user;
                settings_open($user);
            } else {
                Telegram::send($chatId, UI::t('not_found', $user));
            }
            break;

        case 'ids':
            $link = Db::one("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1", [$chatId]);
            if ($link) {
                $new = ((int) $link['seen_tick'] === 1) ? 0 : 1;
                Db::run("UPDATE {p}links SET seen_tick = ? WHERE user_id = ?", [$new, $chatId]);
                Telegram::answer('', $new ? '🟢 شناسه پیام‌ها روشن شد.' : '🔴 شناسه پیام‌ها خاموش شد.');
                $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$chatId]) ?: $user;
                settings_open($user);
            } else {
                Telegram::send($chatId, UI::t('not_found', $user));
            }
            break;
        case 'filter':
            $link = Db::one("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1", [$chatId]);
            if ($link) {
                $new = ((int) $link['filter_on'] === 1) ? 0 : 1;
                Db::run("UPDATE {p}links SET filter_on = ? WHERE user_id = ?", [$new, $chatId]);
                Telegram::answer('', $new ? '🟢 فیلتر پیام‌های دریافتی روشن شد.' : '🔴 فیلتر پیام‌های دریافتی خاموش شد.');
                $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$chatId]) ?: $user;
                settings_open($user);
            } else {
                Telegram::send($chatId, UI::t('not_found', $user));
            }
            break;
        case 'stars':
            stars_show($user);
            break;
        case 'sleep':
            sleep_show($user);
            break;
        case 'close':
            settings_close($user);
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            break;
        case 'whisper_settings':
            $enabled = (int) ($user['whisper_enabled'] ?? 1);
            $new = $enabled ? 0 : 1;
            Db::run("UPDATE {p}users SET whisper_enabled = ? WHERE id = ?", [$new, $chatId]);
            Telegram::send($chatId, $new ? '🟢 نجوا فعال شد.' : '🔴 نجوا غیرفعال شد.');
            break;
        case 'gender':
            $visible = (int) ($user['stranger_visible'] ?? 1);
            $kb = ['inline_keyboard' => [
                [['text' => '👨 مرد', 'callback_data' => 'cb:set:gender:male', 'style' => 'primary'], ['text' => '👩 زن', 'callback_data' => 'cb:set:gender:female', 'style' => 'primary']],
                [['text' => '❓ نامشخص', 'callback_data' => 'cb:set:gender:unknown', 'style' => 'primary']],
                [['text' => ($visible ? '🟢 قابل پیدا شدن: روشن' : '🔴 قابل پیدا شدن: خاموش'), 'callback_data' => 'cb:set:stranger_visible', 'style' => 'primary']],
                [['text' => $t('set_back_settings'), 'callback_data' => 'cb:set:settings', 'style' => 'primary']],
            ]];
            Telegram::send($chatId, '🎭 چت ناشناس و جنسیت\nجنسیت و قابلیت پیدا شدن در stranger matching را تنظیم کنید.', [
                'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'stranger_visible':
            $new = ((int) ($user['stranger_visible'] ?? 1) === 1) ? 0 : 1;
            Db::run("UPDATE {p}users SET stranger_visible = ? WHERE id = ?", [$new, $chatId]);
            Telegram::answer('', '✅ ذخیره شد.');
            $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$chatId]) ?: $user;
            settings_handle_callback($user, 'gender');
            break;
        default:
            settings_open($user);
    }
}

function settings_handle_state(array $user, string $state, string $text): bool
{
    $chatId = (int) $user['id'];
    switch ($state) {
        case 'set_display_name':
            $text = trim($text);
            if (mb_strlen($text) < 2 || mb_strlen($text) > 32) {
                Telegram::send($chatId, UI::t('invalid', $user));
                return true;
            }
            Db::run("UPDATE {p}users SET display_name = ?, state = NULL, state_data = NULL, updated_at = ? WHERE id = ?", [$text, time(), $chatId]);
            Telegram::send($chatId, UI::t('saved', $user), [
                'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            return true;
        case 'set_username':
            $text = trim(ltrim($text, '@'));
            if (!H::validUsername($text)) {
                Telegram::send($chatId, UI::t('invalid', $user));
                return true;
            }
            $taken = Db::one("SELECT id FROM {p}users WHERE username = ? AND id <> ? LIMIT 1", [$text, $chatId]);
            if ($taken) {
                Telegram::send($chatId, '⚠️ این نام کاربری گرفته شده است.');
                return true;
            }
            $changes = (int) Db::value("SELECT username_changes FROM {p}users WHERE id = ? LIMIT 1", [$chatId]);
            if ($changes >= (int) (H::$cfg['limits']['username_changes'] ?? 3)) {
                Telegram::send($chatId, '⚠️ سقف تغییر نام کاربری رسیده است.');
                return true;
            }
            Db::run("UPDATE {p}users SET username = ?, username_changes = username_changes + 1, state = NULL, state_data = NULL, updated_at = ? WHERE id = ?", [$text, time(), $chatId]);
            Telegram::send($chatId, UI::t('saved', $user), [
                'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            return true;
        case 'set_welcome_global':
            $text = trim($text);
            if ($text === '-') {
                H::setSetting('welcome_text', '');
                $msg = '✅ خوش‌آمد غیرفعال شد.';
            } else {
                H::setSetting('welcome_text', mb_substr($text, 0, 1000));
                $msg = UI::t('saved', $user);
            }
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, $msg, [
                'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            return true;
        case 'report_reason':
            $msgId = (int) ($user['state_data'] ?? 0);
            msg_report($user, $msgId, $text);
            return true;
        case 'add_channel':
            $cid = trim($text);
            if (!preg_match('/^-?\d+$/', $cid)) {
                Telegram::send($chatId, UI::t('invalid', $user));
                return true;
            }
            // بررسی ادمین بودن ربات
            $chk = Telegram::call('getChat', ['chat_id' => $cid]);
            if (empty($chk['ok'])) {
                Telegram::send($chatId, UI::t('invalid', $user));
                return true;
            }
            $title = (string) ($chk['result']['title'] ?? '');
            Db::run("INSERT IGNORE INTO {p}channels (user_id, chat_id, title, created_at) VALUES (?, ?, ?, ?)", [$chatId, $cid, $title, time()]);
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, UI::t('saved', $user), [
                'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            H::log($chatId, 'channel_add', ['chat' => $cid]);
            Audit::log($chatId, 'channel_add', 'channel', $cid, 'success', '', ['title' => $title]);
            return true;
        default:
            return false;
    }
}

function blocks_show(array $user): void
{
    $chatId = (int) $user['id'];
    $rows = Db::all(
        "SELECT b.*, u.display_name, u.username, u.uid
         FROM {p}blocks b LEFT JOIN {p}users u ON u.id = b.blocked_id
         WHERE b.user_id = ? ORDER BY b.id DESC",
        [$chatId]
    );
    if (!$rows) {
        Telegram::send($chatId, UI::t('blocks_empty', $user));
        return;
    }
    $lines = ['🚫 لیست بلاک:'];
    foreach ($rows as $r) {
        $name = $r['display_name'] ?: ($r['username'] ?: $r['uid']);
        $lines[] = '• ' . H::e((string) $name) . ' (' . (int) $r['blocked_id'] . ')';
    }
    Telegram::send($chatId, implode("\n", $lines), [
        'reply_markup' => json_encode(['inline_keyboard' => [
            [['text' => '✅ آنبلاک کردن همه', 'callback_data' => 'cb:blocks:clear', 'style' => 'success']],
            [['text' => UI::t('back', $user), 'callback_data' => 'cb:set:close', 'style' => 'primary']],
        ]], JSON_UNESCAPED_UNICODE),
    ]);
}

function blocks_clear(array $user): void
{
    $chatId = (int) $user['id'];
    Db::run("DELETE FROM {p}blocks WHERE user_id = ?", [$chatId]);
    Telegram::answer('', UI::t('unblocked', $user));
    Telegram::send($chatId, UI::t('unblocked', $user));
}

function stats_show(array $user): void
{
    $chatId = (int) $user['id'];
    $msgCount = (int) Db::value("SELECT COUNT(*) FROM {p}messages WHERE from_id = ?", [$chatId]);
    $recvCount = (int) Db::value("SELECT COUNT(*) FROM {p}messages WHERE to_id = ?", [$chatId]);
    $linkCount = (int) Db::value("SELECT COUNT(*) FROM {p}links WHERE user_id = ?", [$chatId]);
    $blockCount = (int) Db::value("SELECT COUNT(*) FROM {p}blocks WHERE user_id = ?", [$chatId]);
    $text = UI::t('stats_title', $user) . "\n\n";
    $text .= "👤 نام: " . H::e((string) ($user['display_name'] ?: ($user['username'] ?: $user['uid']))) . "\n";
    $text .= "🆔 آیدی عددی: " . (int) $user['id'] . "\n";
    $text .= "📤 تعداد پیام‌های ارسال شده: $msgCount\n";
    $text .= "📥 تعداد دریافت پیام‌ها: $recvCount\n";
    // وضعیت لینک اصلی
    $primaryLink = Db::one("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1", [$chatId]);
    $linkStatus = ($primaryLink && (int) ($primaryLink['is_active'] ?? 1) === 1) ? 'فعال' : 'غیرفعال';
    $text .= "🔗 وضعیت لینک: $linkStatus\n";
    // سطح کاربری
    $level = (string) ($user['user_level'] ?? 'normal');
    $levelFa = $level === 'vip' ? 'VIP' : 'معمولی';
    $text .= "📊 سطح کاربری: $levelFa\n";
    // پلاک‌ها
    $plaqueCount = (int) Db::value("SELECT COUNT(*) FROM {p}plaques WHERE user_id = ?", [$chatId]);
    $text .= "🏅 تعداد پلاک‌ها: $plaqueCount\n";
    $text .= "🔗 لینک‌های دلخواه: " . max(0, $linkCount - 1) . "\n";
    // حالت امن
    $safeMode = $primaryLink && (int) ($primaryLink['safe_mode'] ?? 0) === 1 ? 'فعال' : 'غیرفعال';
    $text .= "🔒 حالت امن: $safeMode\n";
    // حالت تگ‌گذاری
    $tagging = (int) ($user['tagging_on'] ?? 0) === 1 ? 'فعال' : 'غیرفعال';
    $text .= "🏷 حالت تگ‌گذاری: $tagging\n";
    $text .= "👤 تغییر نام نمایشی: " . (empty($user['display_name']) ? 'تنظیم نشده' : H::e((string) $user['display_name'])) . "\n";
    // کانال‌ها
    $chanCount = (int) Db::value("SELECT COUNT(*) FROM {p}channels WHERE user_id = ?", [$chatId]);
    $text .= "📢 کانال‌های من: " . ($chanCount > 0 ? $chanCount . ' کانال' : 'ثبت نشده') . "\n";
    // پیام خوش‌آمدگویی
    $welcomeOn = $primaryLink && (int) ($primaryLink['welcome_on'] ?? 0) === 1 ? 'فعال' : 'غیرفعال';
    $text .= "📝 پیام خوش‌آمدگویی: $welcomeOn\n";
    // مخفی کردن نام
    $hideName = (int) ($user['hide_name'] ?? 0) === 1 ? 'فعال' : 'غیرفعال';
    $text .= "🙈 مخفی کردن نام: $hideName\n";
    $text .= "⛔️ بلاک‌ها: $blockCount\n";
    $text .= "🕐 آخرین فعالیت: " . date('Y-m-d H:i', (int) ($user['last_seen_at'] ?? time())) . "\n";
    Telegram::send($chatId, $text);
}

function plaques_show(array $user): void
{
    $chatId = (int) $user['id'];
    $rows = Db::all("SELECT * FROM {p}plaques WHERE user_id = ? ORDER BY earned_at DESC", [$chatId]);
    $lines = ['🏅 پلاک‌های من:'];
    if (!$rows) {
        $lines[] = 'هیچ پلاکی نداری.';
    } else {
        foreach ($rows as $r) {
            $lines[] = '• ' . H::e((string) $r['name']) . ' — ' . date('Y-m-d', (int) $r['earned_at']);
        }
    }
    Telegram::send($chatId, implode("\n", $lines), [
        'reply_markup' => json_encode(['inline_keyboard' => [
            [['text' => UI::t('back', $user), 'callback_data' => 'cb:set:close', 'style' => 'primary']],
        ]], JSON_UNESCAPED_UNICODE),
    ]);
}

function channels_show(array $user): void
{
    $chatId = (int) $user['id'];
    $rows = Db::all("SELECT * FROM {p}channels WHERE user_id = ? ORDER BY id DESC", [$chatId]);
    $lines = [UI::t('set_channels', $user)];
    if (!$rows) {
        $lines[] = UI::t('channels_empty', $user);
    } else {
        foreach ($rows as $r) {
            $lines[] = '• ' . H::e((string) $r['chat_id']) . ' — ' . H::e((string) ($r['title'] ?: ''));
        }
    }
    $kb = ['inline_keyboard' => [
        [['text' => UI::t('add_channel', $user), 'callback_data' => 'cb:channel:add', 'style' => 'success']],
        [['text' => UI::t('back', $user), 'callback_data' => 'cb:set:close', 'style' => 'primary']],
    ]];
    Telegram::send($chatId, implode("\n", $lines), [
        'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
    ]);
}

function stars_show(array $user): void
{
    $chatId = (int) $user['id'];
    $until = (int) ($user['stars_until'] ?? 0);
    if ($until > time()) {
        Telegram::send($chatId, UI::t('stars_ok', $user) . "\nتا " . date('Y-m-d', $until));
        return;
    }
    // فاکتور استارز
    $title = 'Stars Exemption';
    $prices = [['label' => 'Exemption', 'amount' => (int) (H::$cfg['stars']['price'] ?? 50)]];
    $res = Telegram::call('createInvoiceLink', [
        'title'       => $title,
        'description' => '30 days exemption from advanced filter',
        'payload'     => 'stars_exempt:' . $chatId,
        'currency'    => 'XTR',
        'prices'      => json_encode($prices),
    ]);
    if (!empty($res['ok']) && !empty($res['result'])) {
        Telegram::send($chatId, UI::t('stars_need', $user) . "\n" . $res['result']);
    } else {
        Telegram::send($chatId, UI::t('stars_need', $user));
    }
}

function sleep_show(array $user): void
{
    $chatId = (int) $user['id'];
    $link = Db::one("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1", [$chatId]);
    if (!$link) {
        Telegram::send($chatId, UI::t('not_found', $user));
        return;
    }
    $id = (int) $link['id'];
    Telegram::send($chatId, '🌙 حالت خواب لینک اصلی', [
        'reply_markup' => json_encode(['inline_keyboard' => [
            [['text' => ((int) $link['sleep_on'] === 1 ? '🔴 خاموش کن' : '🟢 روشن کن'), 'callback_data' => "cb:link:sleep:$id", 'style' => 'primary']],
            [['text' => '✏️ تنظیم متن', 'callback_data' => "cb:link:sleeptext:$id", 'style' => 'primary']],
            [['text' => UI::t('back', $user), 'callback_data' => 'cb:set:close', 'style' => 'primary']],
        ]], JSON_UNESCAPED_UNICODE),
    ]);
}
