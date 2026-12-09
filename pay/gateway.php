<?php
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/
// این فایل فقط از فایل‌های دیگر خوانده می‌شود.
if (!isset($connect)) {
    http_response_code(403);
    exit('Forbidden');
}

//======================// خواندن تنظیمات درگاه //======================//
function gw_row($connect)
{
    $row = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `gateway` LIMIT 1"));
    return $row ? $row : ['enabled' => 'off', 'api_key' => '', 'webhook_secret' => '', 'base_url' => ''];
}

function gw_ready($gw)
{
    return $gw['enabled'] === 'on' && $gw['api_key'] !== '' && $gw['base_url'] !== '';
}

//======================// درخواست به سرور درگاه //======================//
function gw_api($gw, $method, $path, $body = null)
{
    $url = rtrim($gw['base_url'], '/') . $path;
    $ch = curl_init($url);
    $headers = ['X-API-Key: ' . $gw['api_key'], 'Accept: application/json'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'json' => json_decode((string) $raw, true), 'raw' => $raw];
}

//======================// بررسی امضای اعلان پرداخت //======================//
function gw_verify($rawBody, $header, $secret, $now = null)
{
    if ($secret === '' || !preg_match('/^t=(\d{10}),v1=([a-f0-9]{64})$/', (string) $header, $m)) {
        return false;
    }
    $now = $now === null ? time() : $now;
    if (abs($now - (int) $m[1]) > 300) {
        return false;
    }
    return hash_equals(hash_hmac('sha256', $m[1] . '.' . $rawBody, $secret), $m[2]);
}

//======================// وضعیت‌ها //======================//
function gw_is_paid($status)
{
    return $status === 'confirmed' || $status === 'completed';
}

function gw_is_failed($status)
{
    return $status === 'rejected' || $status === 'expired' || $status === 'cancelled';
}

//======================// ثبت پرداخت (فقط یک بار) //======================//
function gw_mark_paid($connect, $pay)
{
    $id = (int) $pay['id'];
    $uid = (int) $pay['user_id'];
    $amount = (int) $pay['amount'];
    $now = time();
    // اگر کاربر در دیتابیس نباشد، پول ثبت نمی‌شود.
    $exists = mysqli_fetch_assoc(mysqli_query($connect, "SELECT `id` FROM `user` WHERE `id` = '$uid' LIMIT 1"));
    if (!$exists) {
        return false;
    }
    $connect->query("UPDATE `payments` SET `status` = 'paid', `updated_at` = '$now' WHERE `id` = '$id' AND `status` <> 'paid' LIMIT 1");
    if ($connect->affected_rows !== 1) {
        return false;
    }
    $connect->query("UPDATE `user` SET `amount` = `amount` + '$amount' WHERE `id` = '$uid' LIMIT 1");
    return true;
}

//======================// صفحه ساده نتیجه //======================//
function gw_page($title, $text, $ok = true)
{
    $color = $ok ? '#1a7f37' : '#b42318';
    $icon = $ok ? '✅' : '⚠️';
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>';
    echo '<style>body{font-family:Tahoma,sans-serif;background:#f5f6f8;margin:0;padding:24px;color:#222}';
    echo '.box{max-width:420px;margin:40px auto;background:#fff;border-radius:14px;padding:24px;box-shadow:0 2px 12px rgba(0,0,0,.08);text-align:center}';
    echo 'h1{font-size:18px;margin:0 0 12px}p{font-size:14px;line-height:1.9;margin:0 0 8px}';
    echo '.tag{display:inline-block;margin-top:14px;padding:6px 14px;border-radius:20px;color:#fff;background:' . $color . ';font-size:13px}';
    echo '.brand{margin-top:18px;font-size:12px;color:#888}</style></head><body><div class="box">';
    echo '<h1>' . $icon . ' ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>';
    echo '<p>' . $text . '</p>';
    echo '<div class="tag">چت ناشناس روراست</div>';
    echo '<div class="brand">پروژه تیم ارگنشین | سازنده: DevParsi</div>';
    echo '</div></body></html>';
}
