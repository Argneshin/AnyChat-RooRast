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

$gw = gw_row($connect);
if (!gw_ready($gw)) {
    header("Location: $web/pay/error.php");
    exit;
}

$Amount  = isset($_GET['amount'])  ? (int) $_GET['amount']  : 0;
$from_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;

if ($Amount < (int) $hadaddfuns || $Amount > (int) $maxaddfuns || $from_id <= 0) {
    header("Location: $web/pay/error.php");
    exit;
}

$userdata = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$from_id' LIMIT 1"));
if (!$userdata) {
    header("Location: $web/pay/error.php");
    exit;
}

$now = time();

// حداکثر ۳ فاکتور باز در ۱۰ دقیقه برای هر کاربر.
$recent = mysqli_num_rows(mysqli_query($connect, "SELECT `id` FROM `payments` WHERE `user_id` = '$from_id' AND `status` = 'pending' AND `created_at` > '" . ($now - 600) . "'"));
if ($recent >= 3) {
    header("Location: $web/pay/error.php");
    exit;
}

$connect->query("INSERT INTO `payments` (`user_id` , `amount` , `status` , `created_at` , `updated_at`) VALUES ('$from_id' , '$Amount' , 'pending' , '$now' , '$now')");
$pay_id = (int) $connect->insert_id;

if ($pay_id <= 0) {
    header("Location: $web/pay/error.php");
    exit;
}

$res = gw_api($gw, 'POST', '/api/v1/invoice/create', [
    'amount'          => $Amount,
    'payment_channel' => 'web',
    'metadata'        => 'pay-' . $pay_id,
    'return_url'      => "$web/pay/callback.php?id=$pay_id",
    'reuse'           => false,
]);

$data = $res['json']['data'] ?? null;

if ($res['code'] !== 200 || empty($res['json']['success']) || empty($data['payment_url']) || empty($data['invoice_token'])) {
    $connect->query("UPDATE `payments` SET `status` = 'failed', `updated_at` = '$now' WHERE `id` = '$pay_id' LIMIT 1");
    header("Location: $web/pay/error.php");
    exit;
}

$token = $connect->real_escape_string((string) $data['invoice_token']);
$total = $connect->real_escape_string((string) ($data['total_toman'] ?? $Amount));
$connect->query("UPDATE `payments` SET `token` = '$token', `total_toman` = '$total', `updated_at` = '$now' WHERE `id` = '$pay_id' LIMIT 1");

header("Location: " . $data['payment_url'], true, 303);
exit;
