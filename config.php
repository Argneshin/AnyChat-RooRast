<?php
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
//========================== // token // ==============================
define('API_KEY', 'Token'); // توکن ربات
define('API_URL', 'https://api.telegram.org/bot' . API_KEY . '/');
//========================== // config // ==============================
$admin    = "Admin"; // آیدی عددی ادمین اصلی (فقط عدد، بدون @)

$channel  = "Chnl"; // آیدی کانال بدون @
$usernamebot  = "Bot"; // آیدی ربات

$web = "https://telegram.server.com/Chat"; // محل قرارگیری سورس

$botname = "چت ناشناس روراست";
$channellog = "-1000000";

$support = "Sup";

$installKey = "ChangeMe"; // کلید نصب دیتابیس (lib/table.php) - حتما عوض کن

$webhookSecret = ""; // توکن امنیتی وبهوک تلگرام - خالی = بررسی نمی‌شود

$hadaddfuns = "1000"; // حداقل شارژ حساب
$maxaddfuns = "10000"; // حداکثر شارژ حساب

$token_amount = "100000"; // به ازای هر حرف چقدر قیمتش بیشتر شه
$start_token = "7"; // از ۷ حرف به بعد مجانیه
//========================== // database // ==============================
$dbuser = "Db"; // یوزر دیتابیس
$dbpass = "Db"; // رمز دیتابیس
$dbname = "Db"; // نام دیتابیس
$connect = @new mysqli('localhost', $dbuser, $dbpass, $dbname);
if ($connect->connect_error) {
    error_log('DB connect error: ' . $connect->connect_error);
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
    }
    exit('Database connection error.');
}
$connect->set_charset('utf8mb4');
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/