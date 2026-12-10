<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/handlers/ui.php';
require_once __DIR__ . '/handlers/menu.php';
require_once __DIR__ . '/handlers/settings.php';
require_once __DIR__ . '/handlers/links.php';
require_once __DIR__ . '/handlers/messages.php';
require_once __DIR__ . '/handlers/admin.php';

// وبهوک: فقط POST و secret اجباری
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
$ct = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
if (stripos($ct, 'application/json') === false) {
    http_response_code(415);
    exit;
}
$len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($len < 0 || $len > 1048576) {
    http_response_code(413);
    exit;
}
$secret = (string) H::setting('webhook_secret', '');
$gotSecret = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if ($secret === '' || !hash_equals($secret, $gotSecret)) {
    http_response_code(403);
    exit;
}

$raw = file_get_contents('php://input');
$update = json_decode($raw ?: '', true, 512, JSON_INVALID_UTF8_IGNORE);
if (!is_array($update)) {
    http_response_code(400);
    exit;
}
// جلوگیری از پردازش دوبارهٔ یک Update
if (isset($update['update_id'])) {
    $updId = (int) $update['update_id'];
    if ($updId > 0) {
        try {
            Db::insert("INSERT INTO {p}webhook_updates (update_id, created_at) VALUES (?, ?)", [$updId, time()]);
        } catch (Throwable $e) {
            http_response_code(200);
            echo 'ok';
            exit;
        }
    }
}

// پردازش آپدیت
try {
    if (isset($update['callback_query'])) {
        process_callback($update['callback_query']);
    } elseif (isset($update['message'])) {
        process_message($update['message']);
    } elseif (isset($update['pre_checkout_query'])) {
        process_pre_checkout($update['pre_checkout_query']);
    } elseif (isset($update['successful_payment'])) {
        process_payment($update['message'] ?? []);
    }
} catch (Throwable $e) {
    error_log('bot error: ' . $e->getMessage());
}

H::runCronIfDue();

http_response_code(200);
echo 'ok';

function process_message(array $message): void
{
    $from = $message['from'] ?? [];
    $userId = (int) ($from['id'] ?? 0);
    if ($userId <= 0) {
        return;
    }
    $user = menu_ensure_user($userId, $from);
    Db::run("UPDATE {p}users SET last_seen_at = ? WHERE id = ?", [time(), $userId]);

    // بن
    if ((int) ($user['is_banned'] ?? 0) === 1) {
        $until = (int) ($user['ban_until'] ?? 0);
        if ($until === 0 || $until > time()) {
            Telegram::send($userId, '⛔️ شما مسدود هستید.');
            return;
        }
        Db::run("UPDATE {p}users SET is_banned = 0, ban_until = NULL WHERE id = ?", [$userId]);
    }

    // /start
    $text = trim((string) ($message['text'] ?? ''));
    if (preg_match('/^\/start(?:\s+(.+))?$/u', $text, $m)) {
        $payload = trim($m[1] ?? '');
        menu_handle_start($user, $payload);
        return;
    }

    // دستورات ادمین
    if ($text === '/admin' && H::isAdmin($userId)) {
        admin_panel($user);
        return;
    }

    // callback از reply keyboard نیست؛ پیام عادی
    msg_handle_update($user, $message);
}

function process_callback(array $cb): void
{
    $from = $cb['from'] ?? [];
    $userId = (int) ($from['id'] ?? 0);
    if ($userId <= 0) {
        return;
    }
    $user = menu_ensure_user($userId, $from);
    $data = (string) ($cb['data'] ?? '');
    $cbId = (string) ($cb['id'] ?? '');
    $chatId = (int) ($cb['message']['chat']['id'] ?? $userId);
    $msgId  = (int) ($cb['message']['message_id'] ?? 0);

    // cb:lang:...
    if (strpos($data, 'cb:lang:') === 0) {
        $lang = substr($data, strlen('cb:lang:'));
        if (in_array($lang, ['fa', 'en'], true)) {
            Db::run("UPDATE {p}users SET lang = ? WHERE id = ?", [$lang, $userId]);
            $user['lang'] = $lang;
            Telegram::answer($cbId, $lang === 'fa' ? '✅ فارسی' : '✅ English');
            // Continue with /start flow
            menu_handle_start($user, '');
        }
        return;
    }
    // cb:sponsor:verify
    if ($data === 'cb:sponsor:verify') {
        $sponsorChannel = H::setting('sponsor_channel', '');
        if ($sponsorChannel !== '') {
            $isMember = H::checkChannelMembership($userId, $sponsorChannel);
            if ($isMember) {
                Telegram::answer($cbId, '✅ تأیید شد');
                Telegram::send($userId, '✅ عضویت تأیید شد. خوش آمدید!');
                $user = menu_ensure_user($userId, $from);
                menu_send_main($userId, $user);
            } else {
                Telegram::answer($cbId, '❌ هنوز عضو نیستید', true);
                $kb = ['inline_keyboard' => [
                    [['text' => '📢 عضویت در کانال اسپانسر', 'url' => 'https://t.me/' . ltrim($sponsorChannel, '@'), 'style' => 'primary']],
                    [['text' => '✅ عضو شدم', 'callback_data' => 'cb:sponsor:verify', 'style' => 'success']],
                ]];
                Telegram::send($userId, "❌ هنوز عضو کانال نیستید. بعد از عضویت دوباره «عضو شدم» را بزنید.", [
                    'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
                ]);
            }
        }
        return;
    }
    // cb:set:...
    if (strpos($data, 'cb:set:') === 0) {
        $sub = substr($data, strlen('cb:set:'));
        if ($sub === 'close') {
            settings_close($user);
            return;
        }
        settings_handle_callback($user, $sub);
        Telegram::answer($cbId);
        return;
    }
    // cb:link:...
    if (strpos($data, 'cb:link:') === 0) {
        $rest = substr($data, strlen('cb:link:'));
        $parts = explode(':', $rest, 2);
        $action = $parts[0];
        $arg = $parts[1] ?? '';
        if ($action === 'open') {
            links_open($user, (int) $arg);
            Telegram::answer($cbId);
            return;
        }
        links_handle_callback($user, $action, $arg);
        Telegram::answer($cbId);
        return;
    }
    // cb:msg:...
    if (strpos($data, 'cb:msg:') === 0) {
        $rest = substr($data, strlen('cb:msg:'));
        $parts = explode(':', $rest, 2);
        $action = $parts[0];
        $arg = $parts[1] ?? '';
        if ($action === 'react') {
            // not used
        }
        msg_callback($user, $action, $arg);
        Telegram::answer($cbId);
        return;
    }
    // cb:react:msgId:emoji
    if (strpos($data, 'cb:react:') === 0) {
        $rest = substr($data, strlen('cb:react:'));
        $parts = explode(':', $rest, 2);
        $msgId = (int) ($parts[0] ?? 0);
        $emoji = (string) ($parts[1] ?? '');
        msg_react($user, $msgId, $emoji);
        Telegram::answer($cbId, $emoji);
        return;
    }
    // cb:blocks:clear
    if ($data === 'cb:blocks:clear') {
        blocks_clear($user);
        Telegram::answer($cbId);
        return;
    }
    // cb:channel:add
    if ($data === 'cb:channel:add') {
        Db::run("UPDATE {p}users SET state = 'add_channel', state_data = NULL WHERE id = ?", [(int) $user['id']]);
        Telegram::send((int) $user['id'], UI::t('channel_prompt', $user), [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        Telegram::answer($cbId);
        return;
    }
    // cb:admin:...
    if (strpos($data, 'cb:admin:') === 0) {
        $rest = substr($data, strlen('cb:admin:'));
        $parts = explode(':', $rest, 2);
        $action = $parts[0];
        $arg = $parts[1] ?? '';
        admin_handle_callback($user, $action, $arg);
        Telegram::answer($cbId);
        return;
    }
    // cb:stranger:reconnect:<partnerId>
    if (strpos($data, 'cb:stranger:reconnect:') === 0) {
        $partnerId = (int) substr($data, strlen('cb:stranger:reconnect:'));
        Telegram::answer($cbId);
        stranger_reconnect_to($user, $partnerId);
        return;
    }
    // cb:stranger:new
    if ($data === 'cb:stranger:new') {
        Telegram::answer($cbId);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [(int) $user['id']]);
        stranger_matching_start($user, false);
        return;
    }

    // state های متنی کانال
    if ((string) ($user['state'] ?? '') === 'add_channel') {
        // handled in messages state? add here
    }
    Telegram::answer($cbId);
}

function process_pre_checkout(array $q): void
{
    $id = (string) ($q['id'] ?? '');
    $fromId = (int) ($q['from']['id'] ?? 0);
    $payload = (string) ($q['invoice_payload'] ?? '');
    $currency = (string) ($q['currency'] ?? '');
    $amount = (int) ($q['total_amount'] ?? 0);
    $ok = false;
    if ($id !== '' && $fromId > 0 && $currency === 'XTR' && strpos($payload, 'stars_exempt:') === 0) {
        $targetId = (int) substr($payload, strlen('stars_exempt:'));
        if ($targetId === $fromId && $targetId > 0) {
            $expected = (int) (H::$cfg['stars']['price'] ?? 50);
            if ($expected > 0 && $amount === $expected) {
                $ok = true;
            }
        }
    }
    Telegram::call('answerPreCheckoutQuery', [
        'pre_checkout_query_id' => $id,
        'ok' => $ok,
        'error_message' => $ok ? null : 'پرداخت نامعتبر است.',
    ]);
    if (!$ok) {
        H::log($fromId, 'pre_checkout_rejected', ['payload' => $payload, 'amount' => $amount]);
    }
}

function process_payment(array $message): void
{
    // successful_payment در message است
    $sp = $message['successful_payment'] ?? null;
    if (!is_array($sp)) {
        return;
    }
    $payload = (string) ($sp['invoice_payload'] ?? '');
    if (strpos($payload, 'stars_exempt:') !== 0) {
        return;
    }
    $userId = (int) substr($payload, strlen('stars_exempt:'));
    $chargeId = (string) ($sp['telegram_payment_charge_id'] ?? '');
    $amount = (int) ($sp['total_amount'] ?? 0);
    $currency = (string) ($sp['currency'] ?? '');
    if ($chargeId === '' || $userId <= 0 || $userId !== (int) ($message['from']['id'] ?? 0)) {
        return;
    }
    $expected = (int) (H::$cfg['stars']['price'] ?? 50);
    if ($currency !== 'XTR' || $expected <= 0 || $amount !== $expected) {
        H::log($userId, 'payment_invalid', ['charge' => $chargeId, 'amount' => $amount, 'currency' => $currency]);
        return;
    }
    $exists = Db::one("SELECT id FROM {p}star_payments WHERE charge_id = ? LIMIT 1", [$chargeId]);
    if ($exists) {
        return;
    }
    $days = (int) (H::$cfg['stars']['days'] ?? 30);
    Db::insert(
        "INSERT INTO {p}star_payments (user_id, charge_id, amount, days, created_at) VALUES (?, ?, ?, ?, ?)",
        [$userId, $chargeId, (int) ($sp['total_amount'] ?? 0), $days, time()]
    );
    $until = time() + $days * 86400;
    Db::run("UPDATE {p}users SET stars_until = ? WHERE id = ?", [$until, $userId]);
    Telegram::send($userId, UI::t('stars_ok', $user ?? ['lang' => 'fa']) . "\nتا " . date('Y-m-d', $until));
    H::log($userId, 'stars_paid', ['charge' => $chargeId]);
}
