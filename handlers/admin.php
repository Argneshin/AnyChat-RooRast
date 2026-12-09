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
    $text = "🛡 پنل مدیریت\n\n";
    $text .= "👥 کاربران: $users\n";
    $text .= "💬 پیام‌ها: $msgs\n";
    $text .= "🔗 لینک‌ها: $links\n";
    $text .= "🚩 گزارش‌های باز: $reports\n";
    $kb = ['inline_keyboard' => [
        [['text' => '👥 کاربران', 'callback_data' => 'cb:admin:users'], ['text' => '🚩 گزارش‌ها', 'callback_data' => 'cb:admin:reports']],
        [['text' => '📢 همگانی', 'callback_data' => 'cb:admin:broadcast'], ['text' => '📊 لاگ‌ها', 'callback_data' => 'cb:admin:logs']],
        [['text' => '⚙️ تنظیمات', 'callback_data' => 'cb:admin:settings']],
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
            $rows = Db::all("SELECT id, uid, username, display_name, is_banned FROM {p}users ORDER BY id DESC LIMIT 20");
            $lines = ['👥 آخرین کاربران:'];
            foreach ($rows as $r) {
                $name = $r['display_name'] ?: ($r['username'] ?: $r['uid']);
                $ban = (int) $r['is_banned'] === 1 ? ' ⛔' : '';
                $lines[] = '• ' . (int) $r['id'] . ' ' . H::e((string) $name) . $ban;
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
        $users = Db::all("SELECT id FROM {p}users");
        $sent = 0;
        foreach ($users as $u) {
            if (Telegram::send((int) $u['id'], "📢 " . H::e($text)) > 0) {
                $sent++;
            }
        }
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, "✅ ارسال شد به $sent کاربر.", [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        H::log($chatId, 'broadcast', ['sent' => $sent]);
        return true;
    }
    return false;
}
