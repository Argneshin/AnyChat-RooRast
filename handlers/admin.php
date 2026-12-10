<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

function admin_panel(array $user): void
{
    $chatId = (int) $user['id'];
    if (!H::isAdmin($chatId)) {
        Telegram::send($chatId, UI::t('admin_only', $user));
        return;
    }
    $users = (int) Db::value("SELECT COUNT(*) FROM {p}users");
    $msgs  = (int) Db::value("SELECT COUNT(*) FROM {p}messages");
    $links = (int) Db::value("SELECT COUNT(*) FROM {p}links");
    $reports = (int) Db::value("SELECT COUNT(*) FROM {p}reports WHERE handled = 0");
    Audit::log($chatId, 'admin_panel_view', 'admin', null, 'success');
    $text = "🛡 پنل مدیریت\n\n";
    $text .= "👥 کاربران: $users\n";
    $text .= "💬 پیام‌ها: $msgs\n";
    $text .= "🔗 لینک‌ها: $links\n";
    $text .= "🚩 گزارش‌های باز: $reports\n";
    $kb = ['inline_keyboard' => [
        [['text' => '👥 کاربران', 'callback_data' => 'cb:admin:users', 'style' => 'primary'], ['text' => '🚩 گزارش‌ها', 'callback_data' => 'cb:admin:reports', 'style' => 'danger']],
        [['text' => '📢 همگانی', 'callback_data' => 'cb:admin:broadcast', 'style' => 'primary'], ['text' => '📊 لاگ‌ها', 'callback_data' => 'cb:admin:logs', 'style' => 'primary']],
        [['text' => '👤 مدیریت کاربر', 'callback_data' => 'cb:admin:manage_user', 'style' => 'primary']],
        [['text' => '📢 اسپانسر/تبلیغات', 'callback_data' => 'cb:admin:sponsor', 'style' => 'success']],
        [['text' => '⚙️ تنظیمات', 'callback_data' => 'cb:admin:settings', 'style' => 'primary']],
    ]];
    Telegram::send($chatId, $text, [
        'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
    ]);
}

function admin_handle_callback(array $user, string $action, string $arg): void
{
    $chatId = (int) $user['id'];
    if (!H::isAdmin($chatId)) {
        Telegram::answer('', UI::t('admin_only', $user), true);
        return;
    }
    switch ($action) {
        case 'users':
            $rows = Db::all("SELECT id, uid, username, display_name, is_banned, user_level FROM {p}users ORDER BY id DESC LIMIT 20");
            $lines = ['👥 آخرین کاربران:'];
            foreach ($rows as $r) {
                $name = $r['display_name'] ?: ($r['username'] ?: $r['uid']);
                $ban = (int) $r['is_banned'] === 1 ? ' ⛔' : '';
                $lvl = ((string) ($r['user_level'] ?? 'normal') === 'vip') ? ' VIP' : '';
                $lines[] = '• ' . (int) $r['id'] . ' ' . H::e((string) $name) . $lvl . $ban;
            }
            Telegram::send($chatId, implode("\n", $lines));
            break;
        case 'reports':
            $rows = Db::all("SELECT * FROM {p}reports WHERE handled = 0 ORDER BY id DESC LIMIT 20");
            if (!$rows) {
                Telegram::send($chatId, '✅ گزارش بازی نیست.');
                break;
            }
            foreach ($rows as $r) {
                Telegram::send($chatId, "🚩 گزارش #" . (int) $r['id'] . "\nپیام: " . (int) $r['message_id'] . "\nدلیل: " . H::e((string) $r['reason']));
            }
            break;
        case 'broadcast':
            Db::run("UPDATE {p}users SET state = 'admin_broadcast', state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, '📢 متن پیام همگانی را بفرست.', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'logs':
            $rows = Db::all("SELECT * FROM {p}logs ORDER BY id DESC LIMIT 20");
            $lines = ['📊 آخرین لاگ‌ها:'];
            foreach ($rows as $r) {
                $lines[] = '• ' . H::e((string) $r['action']) . ' — ' . (int) $r['actor_id'];
            }
            Telegram::send($chatId, implode("\n", $lines));
            break;
        case 'settings':
            Telegram::send($chatId, '⚙️ تنظیمات ربات: ' . H::setting('bot_enabled', '1'));
            break;
        case 'sponsor':
            admin_sponsor_show($user);
            break;
        case 'sponsor_channel':
            Db::run("UPDATE {p}users SET state = 'admin_sponsor_channel', state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, '📢 آیدی کانال اسپانسر را بفرست (مثلاً @channel یا -100...):', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'sponsor_adtext':
            Db::run("UPDATE {p}users SET state = 'admin_sponsor_adtext', state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, '📝 متن تبلیغ را بفرست:', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'sponsor_adlink':
            Db::run("UPDATE {p}users SET state = 'admin_sponsor_adlink', state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, '🔗 لینک تبلیغ را بفرست:', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'manage_user':
            Db::run("UPDATE {p}users SET state = 'admin_user_lookup', state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, '👤 آیدی عددی یا @username کاربر را بفرست:', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'manage':
            $targetId = (int) $arg;
            if ($targetId <= 0) {
                Telegram::answer('', 'آیدی نامعتبر', true);
                return;
            }
            $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$targetId]);
            if (!$target) {
                Telegram::answer('', 'کاربر یافت نشد', true);
                return;
            }
            admin_show_user_manage($user, $targetId);
            break;
        case 'level':
            $targetId = (int) $arg;
            if ($targetId <= 0) {
                Telegram::answer('', 'آیدی نامعتبر', true);
                return;
            }
            $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$targetId]);
            if (!$target) {
                Telegram::answer('', 'کاربر یافت نشد', true);
                return;
            }
            $new = ((string) ($target['user_level'] ?? 'normal') === 'vip') ? 'normal' : 'vip';
            Db::run("UPDATE {p}users SET user_level = ? WHERE id = ?", [$new, $targetId]);
            H::log($chatId, 'admin_set_level', ['target' => $targetId, 'level' => $new]);
            Audit::log($chatId, 'admin_set_level', 'user', $targetId, 'success', '', ['level' => $new]);
            Telegram::answer('', 'سطح تغییر کرد');
            admin_show_user_manage($user, $targetId);
            break;
        case 'plaque':
            $targetId = (int) $arg;
            if ($targetId <= 0) {
                Telegram::answer('', 'آیدی نامعتبر', true);
                return;
            }
            $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$targetId]);
            if (!$target) {
                Telegram::answer('', 'کاربر یافت نشد', true);
                return;
            }
            Db::run("UPDATE {p}users SET state = 'admin_award_plaque', state_data = ? WHERE id = ?", [(string) $targetId, $chatId]);
            Telegram::send($chatId, '🏅 نام پلاک را بفرست (برای کاربر ' . $targetId . '):', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            break;
        case 'panel':
            admin_panel($user);
            break;
        default:
            admin_panel($user);
    }
}

function admin_handle_state(array $user, string $state, string $text): bool
{
    $chatId = (int) $user['id'];
    if ($state === 'admin_broadcast') {
        $text = trim($text);
        if ($text === '') {
            Telegram::send($chatId, UI::t('invalid', $user));
            return true;
        }
        $ids = array_column(Db::all("SELECT id FROM {p}users"), 'id');
        $cid = Broadcast::createCampaign($chatId, 'Broadcast', $text);
        Broadcast::enqueue($cid, $ids);
        Broadcast::approve($cid);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, "✅ کمپین #$cid ساخته شد و در صف ارسال قرار گرفت.\nتعداد گیرندگان: " . count($ids), [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        Audit::log($chatId, 'broadcast_create', 'campaign', $cid, 'success', '', ['recipients' => count($ids)]);
        H::log($chatId, 'broadcast', ['campaign' => $cid, 'recipients' => count($ids)]);
        return true;
    }
    if ($state === 'admin_user_lookup') {
        $text = trim($text);
        $target = null;
        if (preg_match('/^\d+$/', $text)) {
            $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [(int) $text]);
        } else {
            $t = ltrim($text, '@');
            $target = Db::one("SELECT * FROM {p}users WHERE username = ? LIMIT 1", [$t]);
        }
        if (!$target) {
            Telegram::send($chatId, '❌ کاربر یافت نشد.');
            return true;
        }
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Audit::log($chatId, 'admin_user_lookup', 'user', (int) $target['id'], 'success');
        admin_show_user_manage($user, (int) $target['id']);
        return true;
    }
    if (in_array($state, ['admin_sponsor_channel', 'admin_sponsor_adtext', 'admin_sponsor_adlink'], true)) {
        if (admin_handle_sponsor_state($user, $state, $text)) {
            return true;
        }
    }
    if ($state === 'admin_award_plaque') {
        $targetId = (int) ($user['state_data'] ?? 0);
        if ($targetId <= 0) {
            $row = Db::one("SELECT state_data FROM {p}users WHERE id = ? LIMIT 1", [$chatId]);
            $targetId = (int) ($row['state_data'] ?? 0);
        }
        $name = trim($text);
        if ($name === '') {
            Telegram::send($chatId, UI::t('invalid', $user));
            return true;
        }
        if ($targetId <= 0) {
            Telegram::send($chatId, '❌ کاربر مشخص نشده.');
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            return true;
        }
        Db::insert("INSERT INTO {p}plaques (user_id, name, earned_at) VALUES (?, ?, ?)", [$targetId, mb_substr($name, 0, 64), time()]);
        H::log($chatId, 'admin_award_plaque', ['target' => $targetId, 'name' => $name]);
        Audit::log($chatId, 'admin_award_plaque', 'user', $targetId, 'success', '', ['name' => $name]);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, "✅ پلاک «" . H::e($name) . "» به کاربر $targetId اعطا شد.", [
            'reply_markup' => json_encode(['inline_keyboard' => [
                                 [['text' => '🔙 بازگشت به مدیریت کاربر', 'callback_data' => 'cb:admin:manage:' . $targetId, 'style' => 'primary']],
                 [['text' => '🔙 پنل مدیریت', 'callback_data' => 'cb:admin:panel', 'style' => 'primary']],
            ]], JSON_UNESCAPED_UNICODE),
        ]);
        return true;
    }
    return false;
}

function admin_sponsor_show(array $user): void
{
    $chatId = (int) $user['id'];
    $sponsorChannel = H::setting('sponsor_channel', '');
    $adText = H::setting('sponsor_ad_text', '');
    $adLink = H::setting('sponsor_ad_link', '');
    $text = "📢 تنظیمات اسپانسر/تبلیغات\n\n";
    $text .= "📢 کانال اسپانسر: " . ($sponsorChannel !== '' ? $sponsorChannel : 'تنظیم نشده') . "\n";
    $text .= "📝 متن تبلیغ: " . ($adText !== '' ? mb_substr($adText, 0, 100) : 'تنظیم نشده') . "\n";
    $text .= "🔗 لینک تبلیغ: " . ($adLink !== '' ? $adLink : 'تنظیم نشده') . "\n";
    $kb = ['inline_keyboard' => [
        [['text' => '📢 تنظیم کانال اسپانسر', 'callback_data' => 'cb:admin:sponsor_channel', 'style' => 'primary']],
        [['text' => '📝 تنظیم متن تبلیغ', 'callback_data' => 'cb:admin:sponsor_adtext', 'style' => 'primary']],
        [['text' => '🔗 تنظیم لینک تبلیغ', 'callback_data' => 'cb:admin:sponsor_adlink', 'style' => 'primary']],
        [['text' => '🔙 پنل مدیریت', 'callback_data' => 'cb:admin:panel', 'style' => 'primary']],
    ]];
    Telegram::send($chatId, $text, ['reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE)]);
}

function admin_show_user_manage(array $user, int $targetId): void
{
    $chatId = (int) $user['id'];
    $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$targetId]);
    if (!$target) {
        Telegram::send($chatId, '❌ کاربر یافت نشد.');
        return;
    }
    $level = (string) ($target['user_level'] ?? 'normal');
    $levelFa = $level === 'vip' ? 'VIP' : 'معمولی';
    $plaqueCount = (int) Db::value("SELECT COUNT(*) FROM {p}plaques WHERE user_id = ?", [$targetId]);
    $name = $target['display_name'] ?: ($target['username'] ?: $target['uid']);
    $text = "👤 مدیریت کاربر\n\n";
    $text .= "🆔 آیدی: " . (int) $target['id'] . "\n";
    $text .= "👤 نام: " . H::e((string) $name) . "\n";
    $text .= "🔗 username: " . H::e((string) ($target['username'] ?? '-')) . "\n";
    $text .= "📊 سطح: " . $levelFa . "\n";
    $text .= "🏅 پلاک‌ها: " . $plaqueCount . "\n";
    $text .= "⛔️ بن: " . ((int) ($target['is_banned'] ?? 0) === 1 ? 'بله' : 'خیر') . "\n";
    $kb = ['inline_keyboard' => [
                 [['text' => '📊 تغییر سطح (' . $levelFa . ' → ' . ($level === 'vip' ? 'معمولی' : 'VIP') . ')', 'callback_data' => 'cb:admin:level:' . $targetId, 'style' => 'primary']],
         [['text' => '🏅 اعطای پلاک', 'callback_data' => 'cb:admin:plaque:' . $targetId, 'style' => 'success']],
         [['text' => '🔙 بازگشت به پنل', 'callback_data' => 'cb:admin:panel', 'style' => 'primary']],
    ]];
    Telegram::send($chatId, $text, ['reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE)]);
}

function admin_handle_sponsor_state(array $user, string $state, string $text): bool
{
    $chatId = (int) $user['id'];
    $text = trim($text);
    if ($state === 'admin_sponsor_channel') {
        if ($text === '') {
            Telegram::send($chatId, UI::t('invalid', $user));
            return true;
        }
        H::setSetting('sponsor_channel', $text);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, UI::t('saved', $user), [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        H::log($chatId, 'admin_set_sponsor_channel', ['channel' => $text]);
        Audit::log($chatId, 'admin_set_sponsor_channel', 'setting', 'sponsor_channel', 'success', '', ['value' => $text]);
        return true;
    }
    if ($state === 'admin_sponsor_adtext') {
        H::setSetting('sponsor_ad_text', mb_substr($text, 0, 1000));
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, UI::t('saved', $user), [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        H::log($chatId, 'admin_set_sponsor_adtext', ['text' => mb_substr($text, 0, 100)]);
        Audit::log($chatId, 'admin_set_sponsor_adtext', 'setting', 'sponsor_ad_text', 'success');
        return true;
    }
    if ($state === 'admin_sponsor_adlink') {
        H::setSetting('sponsor_ad_link', $text);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, UI::t('saved', $user), [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        H::log($chatId, 'admin_set_sponsor_adlink', ['link' => $text]);
        Audit::log($chatId, 'admin_set_sponsor_adlink', 'setting', 'sponsor_ad_link', 'success');
        return true;
    }
    return false;
}

