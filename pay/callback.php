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

$pay_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pay = $pay_id > 0 ? mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `payments` WHERE `id` = '$pay_id' LIMIT 1")) : null;

if (!$pay) {
    gw_page('پرداخت پیدا نشد', 'این پرداخت در سیستم ثبت نشده است.', false);
    exit;
}

$gw = gw_row($connect);

// اگر هنوز نتیجه‌ای ثبت نشده، وضعیت را از سرور درگاه بخوان.
if ($pay['status'] === 'pending' && gw_ready($gw) && !empty($pay['token'])) {
    $res = gw_api($gw, 'GET', '/api/v1/invoice/' . rawurlencode($pay['token']));
    if ($res['code'] === 200 && !empty($res['json']['success'])) {
        $status = (string) ($res['json']['data']['status'] ?? 'pending');
        if (gw_is_paid($status)) {
            gw_mark_paid($connect, $pay);
            $pay['status'] = 'paid';
        } elseif (gw_is_failed($status)) {
            $connect->query("UPDATE `payments` SET `status` = 'failed', `updated_at` = '" . time() . "' WHERE `id` = '$pay_id' AND `status` = 'pending' LIMIT 1");
            $pay['status'] = 'failed';
        }
    }
}

$amount = number_format((int) $pay['amount']);

if ($pay['status'] === 'paid') {
    gw_page('پرداخت تایید شد', "مبلغ $amount تومان به موجودی حساب شما اضافه شد.<br>برای دیدن موجودی به ربات برگردید.", true);
} elseif ($pay['status'] === 'failed') {
    gw_page('پرداخت انجام نشد', "پرداخت $amount تومانی تایید نشد.<br>اگر مبلغ را پرداخت کرده‌اید، چند دقیقه بعد دوباره بررسی کنید.", false);
} else {
    gw_page('در حال بررسی', "پرداخت $amount تومانی شما در حال بررسی است.<br>بعد از تایید، موجودی به حساب شما اضافه می‌شود.", true);
}
