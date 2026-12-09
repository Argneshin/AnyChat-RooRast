<?php
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/
ob_start();
include __DIR__ . '/../config.php';
include __DIR__ . '/gateway.php';

$now = time();
$raw = file_get_contents('php://input');
$gw = gw_row($connect);

if (!gw_ready($gw) || $gw['webhook_secret'] === '') {
    http_response_code(503);
    exit('unavailable');
}

$signature = $_SERVER['HTTP_X_STARBOT_SIGNATURE_V2'] ?? '';
if (!gw_verify($raw, $signature, $gw['webhook_secret'])) {
    http_response_code(401);
    exit('unauthorized');
}

// هر اعلان فقط یک بار پردازش می‌شود.
$delivery = substr((string) ($_SERVER['HTTP_X_STARBOT_DELIVERY'] ?? ''), 0, 64);
if ($delivery !== '') {
    $delivery = $connect->real_escape_string($delivery);
    $connect->query("INSERT IGNORE INTO `payment_events` (`delivery` , `created_at`) VALUES ('$delivery' , '$now')");
    if ($connect->affected_rows === 0) {
        http_response_code(200);
        exit('ok');
    }
}

$evt = json_decode($raw, true);
if (!is_array($evt)) {
    http_response_code(200);
    exit('ok');
}

try {
    $event = (string) ($evt['event'] ?? '');
    $token = $connect->real_escape_string((string) ($evt['invoice_token'] ?? ''));

    if ($token !== '') {
        $pay = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `payments` WHERE `token` = '$token' LIMIT 1"));

        if ($pay) {
            if ($event === 'invoice.confirmed' || $event === 'invoice.completed') {
                $sent = (int) round((float) ($evt['total_toman'] ?? 0));
                $stored = (int) round((float) $pay['total_toman']);
                // اگر مبلغ ذخیره نشده بود، مبلغ فاکتور را قبول می‌کنیم.
                if ($stored === 0 || $sent === $stored) {
                    gw_mark_paid($connect, $pay);
                }
            } elseif ($event === 'invoice.rejected' || $event === 'invoice.expired' || $event === 'invoice.cancelled') {
                $id = (int) $pay['id'];
                $connect->query("UPDATE `payments` SET `status` = 'failed', `updated_at` = '$now' WHERE `id` = '$id' AND `status` = 'pending' LIMIT 1");
            }
        }
    }
} catch (Throwable $e) {
    // اگر پردازش خطا داد، شناسه تحویل پاک می‌شود تا دوباره تلاش شود.
    if ($delivery !== '') {
        $connect->query("DELETE FROM `payment_events` WHERE `delivery` = '$delivery'");
    }
    http_response_code(500);
    exit('error');
}

http_response_code(200);
echo 'ok';
