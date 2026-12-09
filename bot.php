<?php
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/
ob_start();
include_once __DIR__ . '/config.php';
include_once __DIR__ . '/lib/jdf.php';
//========================== // bot // ==============================
function bot($method, $datas = [])
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.telegram.org/bot' . API_KEY . '/' . $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $datas);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $result = curl_exec($ch);
    curl_close($ch);
    return json_decode((string) $result);
}
function bot_msg_id($response)
{
    return (is_object($response) && isset($response->result->message_id)) ? (int) $response->result->message_id : 0;
}
//========================== // cron // ==============================
// در حالت خط فرمان (کرون) فقط توابع تعریف می‌شوند و بقیه کد اجرا نمی‌شود.
if (PHP_SAPI === 'cli') {
    return;
}
//========================== // webhook guard //==========================//
$webhookSecret = $webhookSecret ?? '';
if ($webhookSecret !== '') {
    $given_secret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
    if (!hash_equals((string) $webhookSecret, (string) $given_secret)) {
        http_response_code(403);
        exit;
    }
}
//========================== // update // ==============================
$update = json_decode(file_get_contents('php://input'));
$message = null;
$message_id = 0;
$text = '';
$chat_id = 0;
$tc = '';
$first_name = '';
$username = '';
$from_id = 0;
$data = '';
$callback_query_id = '';
$user = null;
$block = null;
$ar = [];
$d4 = [];
if (isset($update->message)) {
    $message = $update->message;
    $message_id = $message->message_id ?? 0;
    $text = safe($message->text ?? '');
    $chat_id = $message->chat->id ?? 0;
    $tc = $message->chat->type ?? '';
    $first_name = $message->from->first_name ?? '';
    $username = $message->from->username ?? '';
    $from_id = $message->from->id ?? 0;
    // databse
    $user = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$from_id' LIMIT 1"));
    $block = mysqli_query($connect, "SELECT * FROM `block` WHERE `id` = '$from_id' LIMIT 1");
}
if (isset($update->callback_query)) {
    $callback_query = $update->callback_query;
    $callback_query_id = $callback_query->id ?? '';
    $data = $callback_query->data ?? '';
    $from_id = $callback_query->from->id ?? 0;
    $message_id = $callback_query->message->message_id ?? 0;
    $chat_id = $callback_query->message->chat->id ?? 0;
    // databse
    $user = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$from_id' LIMIT 1"));
    $block = mysqli_query($connect, "SELECT * FROM `block` WHERE `id` = '$from_id' LIMIT 1");
}
if (!is_array($user)) {
    $user = ['id' => null, 'amount' => 0, 'step' => 'none', 'link' => null, 'silent' => 'false', 'copy' => 'false'];
}
$creator = $admin;
$admin = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `admin` WHERE `admin` = '" . (int) $from_id . "' LIMIT 1"));
if (!$admin) {
    $admin = ['admin' => -1];
}
// سازنده همیشه دسترسی ادمین دارد، حتی اگر از جدول admin حذف شود.
if ((string) $from_id !== '' && (string) $from_id === (string) $creator) {
    $admin = ['admin' => $from_id];
}
$settings = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `settings` LIMIT 1"));
if (!$settings) {
    $settings = ['main_menu' => 'on', 'favorite_user' => 'on', 'help_support' => 'on', 'charge_account' => 'on', 'favorite_link' => 'on', 'addfunslog' => null];
}
$gateway = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `gateway` LIMIT 1"));
if (!$gateway) {
    $gateway = ['enabled' => 'off', 'api_key' => '', 'webhook_secret' => '', 'base_url' => ''];
}
date_default_timezone_set('Asia/Tehran');
$timestamp = time();
// اگر کاربر در دیتابیس نیست، همین حالا ثبت شود تا تغییر step همیشه ذخیره شود.
if ($from_id > 0 && empty($user['id'])) {
    $connect->query("INSERT IGNORE INTO `user` (`id` , `create_at` , `update_at`) VALUES ('" . (int) $from_id . "' , '$timestamp' , '$timestamp')");
    $fresh_user = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '" . (int) $from_id . "' LIMIT 1"));
    if (is_array($fresh_user)) {
        $user = $fresh_user;
    }
}
$time = date('H:i');
$date = gregorian_to_jalali(date('Y'), date('m'), date('d'), '/');
$ToDay = jdate('l');
$send = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `sendall` LIMIT 1"));
if (!$send) {
    $send = ['step' => 'none', 'admin' => null, 'messageid' => null, 'text' => '', 'chat' => '', 'sended' => 0];
}

//==============================// function //==============================//
function curl($url)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    return json_decode(curl_exec($ch));
}
function convert($string)
{
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic = ['٩', '٨', '٧', '٦', '٥', '٤', '٣', '٢', '١', '٠'];
    $num = range(0, 9);
    $convertedPersianNums = str_replace($persian, $num, $string);
    $englishNumbersOnly = str_replace($arabic, $num, $convertedPersianNums);
    return $englishNumbersOnly;
}
function Takhmin($fil)
{
    if ($fil <= 100) {
        return "1";
    } else {
        $besanie = $fil / 100;
        return ceil($besanie) + 1;
    }
}
function safe($text)
{
    global $connect;
    return $connect->real_escape_string((string) $text);
}
function esc($value)
{
    global $connect;
    return $connect->real_escape_string((string) $value);
}
function esc_int($value)
{
    return (string) (int) $value;
}
function esc_col($value, array $allowed)
{
    return in_array($value, $allowed, true) ? $value : null;
}
function CanSendRequest($results)
{
    $ok = true;
    foreach ($results as $result)
        if ($result == false)
            $ok = false;
    return $ok;
}
function objectToArrays($object)
{
    if (!is_object($object) && !is_array($object)) {
        return $object;
    }
    if (is_object($object)) {
        $object = get_object_vars($object);
    }
    return array_map("objectToArrays", $object);
}
function generate_key($prefix)
{
    $random_part_1 = substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'), 0, 6);
    $random_part_2 = substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'), 0, 6);
    $key = "{$prefix}-{$random_part_1}-{$random_part_2}";
    return $key;
}
function user_link($prefix)
{
    return generate_key($prefix);
}
function getChatstats($chat_id, $token)
{
    $res = bot('getChatAdministrators', ['chat_id' => $chat_id]);
    return (is_object($res) && !empty($res->ok));
}
function get_status($get_status)
{
    global $settings;
    $get_status = $settings[$get_status] ?? '';
    if ($get_status == "on") {
        return "🟢";
    } elseif ($get_status == "off") {
        return "🔴";
    }
    return "⚪️";
}
//================// Join Function //================//
function IsJoined($token, $User, array $Channels)
{
    $AcceptedRoles = ['administrator', 'creator', 'member'];
    foreach ($Channels as $iterator) {
        $Req = file_get_contents('https://api.telegram.org/bot' . $token . '/getChatMember?chat_id=' . $iterator . '&user_id=' . $User);
        yield in_array(json_decode($Req)->result->status, $AcceptedRoles);
    }
}
function is_join($id)
{
    global $botname;
    global $connect;

    $ar = [];
    $chs = mysqli_query($connect, "SELECT idoruser FROM channels");
    $fil = mysqli_num_rows($chs);
    while ($row = mysqli_fetch_assoc($chs)) {
        $ar[] = $row["idoruser"];
    }
    for ($i = 0; $i < $fil; $i++) {
        $by = $i + 1;
        $okk = $ar[$i];
        $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM channels WHERE idoruser = '$okk' LIMIT 1"));
        $link = $ch['link'];
        $ch_id = $ch['idoruser'];

        $in_ch = array();
        $type = bot("getChatMember", ["chat_id" => "$ch_id", "user_id" => $id]);
        $type = (is_object($type) && isset($type->result->status)) ? $type->result->status : ((is_array($type) && isset($type['result']['status'])) ? $type['result']['status'] : '');
        if ($type == 'creator' || $type == 'administrator' || $type == 'member') {
            $in_ch[$ch_id] = $type;
        } else {
            $keyboard = array();
            for ($j = 0; $j < $fil; $j++) {
                $by = $j + 1;
                $okk = $ar[$j];
                $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM channels WHERE idoruser = '$okk' LIMIT 1"));
                $link = $ch['link'];
                $ch_id = $ch['idoruser'];

                $ch_info = bot("getChat", ["chat_id" => "$ch_id"]);
                $ch_name = (is_object($ch_info) && isset($ch_info->result->title)) ? $ch_info->result->title : $ch_id;
                $keyboard[] = array(array('text' => $ch_name, 'url' => $link));
            }
            $keyboard[] = array(array('text' => '✅ تایید عضویت', 'callback_data' => 'join'));
            $text = "☑️ برای استفاده از ربات « $botname » ابتدا باید وارد کانال های ما شوید

❗️ برای دریافت آموزش ها ، اطلاعیه ها شما باید عضو کانال های ربات شوید

👇 بعد از عضویت در کانال روی دکمه « ✅ تایید عضویت » بزنید 👇";

            bot('sendmessage', [
                'chat_id' => $id,
                'text' => "$text",
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode(array('inline_keyboard' => $keyboard))
            ]);
            // فقط یک پیام عضویت برای هر کاربر.
            break;
        }
    }
}

function check_join($id)
{
    global $connect;
    $in_ch = [];
    $chs = mysqli_query($connect, "SELECT idoruser FROM channels");
    $fil = mysqli_num_rows($chs);
    if ($fil == 0) {
        return true;
    }
    while ($row = mysqli_fetch_assoc($chs)) {
        $ch_id = (string) ($row['idoruser'] ?? '');
        if ($ch_id === '') {
            continue;
        }
        $res = bot("getChatMember", ["chat_id" => $ch_id, "user_id" => $id]);
        // اگر تلگرام پاسخ نداد، کاربر را بیرون نمی‌گذاریم.
        if (!is_object($res) || empty($res->ok)) {
            continue;
        }
        $type = (string) ($res->result->status ?? '');
        if ($type !== 'creator' && $type !== 'administrator' && $type !== 'member') {
            return false;
        }
    }
    return true;
}
//==============================// keybord and Text //==============================//
if ($settings['favorite_user'] == "on" && $settings['help_support'] == "on") {
    $home = json_encode([
        'keyboard' => [
            [['text' => "💌 به مخاطب خاصم وصلم کن"]],
            [['text' => "📬 لینک ناشناس من"], ['text' => "👤 مدیریت حساب"]],
            [['text' => "📚 راهنما و پشتیبانی ☎️"]],
        ],
        'resize_keyboard' => true,
    ]);
} elseif ($settings['favorite_user'] == "on" && $settings['help_support'] == "off") {
    $home = json_encode([
        'keyboard' => [
            [['text' => "💌 به مخاطب خاصم وصلم کن"]],
            [['text' => "📬 لینک ناشناس من"], ['text' => "👤 مدیریت حساب"]],
        ],
        'resize_keyboard' => true,
    ]);
} elseif ($settings['favorite_user'] == "off" && $settings['help_support'] == "on") {
    $home = json_encode([
        'keyboard' => [
            [['text' => "📬 لینک ناشناس من"], ['text' => "👤 مدیریت حساب"]],
            [['text' => "📚 راهنما و پشتیبانی ☎️"]],
        ],
        'resize_keyboard' => true,
    ]);
} elseif ($settings['favorite_user'] == "off" && $settings['help_support'] == "off") {
    $home = json_encode([
        'keyboard' => [
            [['text' => "📬 لینک ناشناس من"], ['text' => "👤 مدیریت حساب"]],
        ],
        'resize_keyboard' => true,
    ]);
}
if (!isset($home)) {
    $home = json_encode([
        'keyboard' => [
            [['text' => "📬 لینک ناشناس من"], ['text' => "👤 مدیریت حساب"]],
        ],
        'resize_keyboard' => true,
    ]);
}
if ($admin['admin'] == $from_id) {
    $homeData = json_decode($home, true);
    $homeData['keyboard'][] = [['text' => '👤 پنل مدیریت 👤']];
    $home = json_encode($homeData);
}
$manage_account = json_encode([
    'keyboard' => [
        [['text' => "💳 شارژ حساب"], ['text' => "👤 اطلاعات حساب"]],
        [['text' => "🔙 بازگشت"]],
    ],
    'resize_keyboard' => true,
]);
$help_support = json_encode([
    'inline_keyboard' => [
        [['text' => "📚 راهنما استفاده", 'callback_data' => "help"], ['text' => "☎️ پشتیبانی ربات", 'callback_data' => "support"]],
    ]
]);
$back = json_encode([
    'keyboard' => [
        [['text' => "🔙 بازگشت"]],
    ],
    'resize_keyboard' => true,
]);
$backpanel = json_encode([
    'keyboard' => [
        [['text' => "برگشت 🔙"]],
    ],
    'resize_keyboard' => true,
]);
$admin_panel = json_encode([
    'keyboard' => [
        [['text' => "📊 آمار ربات 📊"]],
        [['text' => "💬 بخش ارسال"], ['text' => "👤 بخش کاربران"]],
        [['text' => "🤖 تنظیمات ربات"], ['text' => "🔙 بازگشت"]],
    ],
    'resize_keyboard' => true,
]);
$user_section = json_encode([
    'keyboard' => [
        [['text' => "➖ کاهش موجودی"], ['text' => "➕ افزایش موجودی"]],
        [['text' => "❌ حذف مسدودیت"], ['text' => "⚠️ مسدود کردن"]],
        [['text' => "برگشت 🔙"]],
    ],
    'resize_keyboard' => true,
]);
$send_section = json_encode([
    'keyboard' => [
        [['text' => "💬 پیام همگانی"], ['text' => "↗️ فوروارد همگانی"]],
        [['text' => "برگشت 🔙"]],
    ],
    'resize_keyboard' => true,
]);
$setting_section = json_encode([
    'keyboard' => [
        [['text' => "💎 وضعیت ربات"]],
        [['text' => "💳 تنظیمات درگاه"]],
        [['text' => "📣 مدیریت قفل ها"], ['text' => "👤 مدیریت ادمین ها"]],
        [['text' => "برگشت 🔙"]],
    ],
    'resize_keyboard' => true,
]);
function gw_panel_text($gw, $web)
{
    $on = (($gw['enabled'] ?? 'off') === 'on') ? "🟢 فعال" : "🔴 غیرفعال";
    $k = !empty($gw['api_key']) ? "✅ تنظیم شده" : "❌ تنظیم نشده";
    $s = !empty($gw['webhook_secret']) ? "✅ تنظیم شده" : "❌ تنظیم نشده";
    $u = !empty($gw['base_url']) ? "✅ تنظیم شده" : "❌ تنظیم نشده";
    return "💳 تنظیمات درگاه پرداخت\n\nوضعیت: $on\nکلید API: $k\nکلید امنیتی: $s\nآدرس سرور: $u\n\nآدرس بازگشت پرداخت:\n$web/pay/callback.php\n\nآدرس اعلان پرداخت:\n$web/pay/webhook.php";
}
function gw_panel_keys()
{
    return json_encode([
        'inline_keyboard' => [
            [['text' => "🔁 تغییر وضعیت", 'callback_data' => "gw_toggle"]],
            [['text' => "🔑 کلید API", 'callback_data' => "gw_set_api_key"], ['text' => "🔒 کلید امنیتی", 'callback_data' => "gw_set_secret"]],
            [['text' => "🌐 آدرس سرور", 'callback_data' => "gw_set_url"]],
            [['text' => "🗑 حذف تنظیمات", 'callback_data' => "gw_clear"]],
        ]
    ]);
}
$manage_admin = json_encode([
    'keyboard' => [
        [['text' => "➕ افزودن ادمین"]],
        [['text' => "👤 پنل مدیریت 👤"], ['text' => "📚 لیست ادمین ها"]],
    ],
    'resize_keyboard' => true,
]);
$manage_channel = json_encode([
    'keyboard' => [
        [['text' => "➕ افزودن چنل"]],
        [['text' => "👤 پنل مدیریت 👤"], ['text' => "📚 لیست چنل ها"]],
    ],
    'resize_keyboard' => true,
]);
$help_button = json_encode([
    'inline_keyboard' => [
        [['text' => "👈 این ربات چیه؟ به چه درد میخوره؟", 'callback_data' => "help_1"]],
        [['text' => "👈 چطوری به مخاطب خاصم وصل بشم؟", 'callback_data' => "help_2"]],
        [['text' => "👈 چطوری پیام ناشناس دریافت کنم؟", 'callback_data' => "help_3"]],
    ]
]);
$backhp_button = json_encode([
    'inline_keyboard' => [
        [['text' => "بازگشت به صفحه راهنما", 'callback_data' => "help"]],
    ]
]);

$start = "😇 به ربات چت ناشناس روراست خوش آمدید!

👇 امروز میخواید چه کاری براتون انجام بدم؟";

//===========================// data //===========================//

if ($data == "help") {
    bot('editmessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => "🔎 راهنما

من اینجام که کمکت کنم 😃

برای دریافت راهنمایی در مورد هر موضوع، کافیه دکمه شیشه ای موردنظر رو لمس کنی 👇🏻",
        'reply_markup' => $help_button
    ]);
}
if ($data == "help_1") {
    bot('editmessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => "این روبات چیه؟ به چه درد میخوره؟

👈 « $botname » محبوب‌ترین و کامل‌ترین ربات‌ تلگرام شناخته شده که با استفاده از این برنامه :

🔹 میتونی به دوستات اجازه بدی هر حرف یا انتقادی که تو دلشون مونده رو بصورت ناشناس بهت بگن!

🔹 و جذاب تر از همه میتونی به مخاطب خاصت بصورت ناشناس پیام بفرستی 👌",
        'reply_markup' => $backhp_button
    ]);
}
if ($data == "help_2") {
    bot('editmessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => "چطوری به مخاطب خاصم وصل بشم؟

برای اینکه بتونی به مخاطب خاصت وصل بشی باید Username@ یا همون آیدی تلگرام اون شخص رو وارد ربات کـنی یا آیدی عددی اون شخص رو بفرستی تا ببینیم ایشون عضو برنامه هست یا نه! و خیلی راحت بدون اینکه بفهمه کی هستی پیامهای ناشناس بفرستی و حرف دلـتو بهش بگی !😎",
        'reply_markup' => $backhp_button
    ]);
}
if ($data == "help_3") {
    bot('editmessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => "چطوری پیام ناشناس دریافت کنم؟

برای دریافت پیام ناشناس کافیه دستور 👈🏻 /link رو لمس کنی تا لینک اختصاصیت برات ارسال بشه. با فرستادن این لینک به دوستات و گروه‌ها یا با گذاشتن در شبکه‌های اجتماعی مثل فیس‌بوک و توییتر دوستات میتونن حرفی که تو دلشونه رو به صورت ناشناس بهت بزنن. یک متن پیش‌فرض همراه لینک بهت فرستاده میشه که بتونی راحت همون پیام رو فوروارد کنی، البته میتونی متنشو به دلخواه خودت تغییر هم بدی!",
        'reply_markup' => $backhp_button
    ]);
}

if ($data == "support") {
    bot('editmessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => "👮🏻 همکاران ما در خدمت شما هستن

📨 جهت ارتباط به صورت مستقیم 👈🏻 @" . ltrim((string) $support, '@') . " ",
    ]);
}

if ($data == 'join') {
    if (check_join("$from_id") === true) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "☑️ عضویت شما در کانال تایید شد

            $start",
            'reply_to_message_id' => $message_id,
            'reply_markup' => $home
        ]);
    } else {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ - لطفا ابتدا عضو کانال های جوین اجباری شوید.",
            'show_alert' => true
        ]);
    }
}

if (strpos($data, "delad_") !== false and $from_id == $creator) {
    $ok = esc_int(str_replace("delad_", '', $data));
    if ((string) $ok === (string) $creator) {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ سازنده ربات را نمی‌توان حذف کرد.",
            'show_alert' => true
        ]);
        exit;
    }
    $chs = mysqli_query($connect, "select admin from admin");
    $fil = mysqli_num_rows($chs);
    if ($fil == 1) {
        $connect->query("DELETE FROM admin WHERE admin = '$ok'");
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "👇🏻 لیست تمام ادمین های 

❌ تمام ادمین ها حذف شده است.",
            'parse_mode' => "HTML",
        ]);
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "✅ ادمین حذف شد .",
            'show_alert' => false
        ]);
    } else {
        $connect->query("DELETE FROM admin WHERE admin = '$ok'");
        $chs = mysqli_query($connect, "select admin from admin");
        $fil = mysqli_num_rows($chs);
        while ($row = mysqli_fetch_assoc($chs)) {
            $ar[] = $row["admin"];
        }
        for ($i = 0; $i < $fil; $i++) {

            $by = $i + 1;
            $okk = $ar[$i];
            $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM admin WHERE admin = '$okk' LIMIT 1"));
            $link = $ch['admin'];
            if ($link != null) {
                $d4[] = [['text' => "$link", 'callback_data' => 'ior'], ['text' => "❌ حذف", 'callback_data' => "delad_" . $okk . ""]];
            }
        }
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "👇🏻 لیست تمام ادمین ها

❌ ادمین حذف شد .",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'inline_keyboard' => $d4,
            ])
        ]);
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "✅ ادمین حذف شد .",
            'show_alert' => false
        ]);
    }
}

if (strpos($data, "delc_") !== false) {
    if ($admin['admin'] == $from_id) {
        $ok = esc(str_replace("delc_", '', $data));
        $chs = mysqli_query($connect, "select idoruser from channels");
        $fil = mysqli_num_rows($chs);
        if ($fil == 1) {
            $connect->query("DELETE FROM channels WHERE idoruser = '$ok'");
            bot('editMessagetext', [
                'chat_id' => $chat_id,
                'message_id' => $message_id,
                'text' => "👇🏻 لیست تمام چنل های قفل

❌ تمام چنل ها حذف شده است.",
                'parse_mode' => "HTML",
            ]);
            bot('answercallbackquery', [
                'callback_query_id' => $update->callback_query->id,
                'text' => "✅ چنل حذف شد .",
                'show_alert' => false
            ]);
        } else {
            $connect->query("DELETE FROM channels WHERE idoruser = '$ok'");
            $chs = mysqli_query($connect, "select idoruser from channels");
            $fil = mysqli_num_rows($chs);
            while ($row = mysqli_fetch_assoc($chs)) {
                $ar[] = $row["idoruser"];
            }
            for ($i = 0; $i < $fil; $i++) {

                $by = $i + 1;
                $okk = $ar[$i];
                $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM channels WHERE idoruser = '$okk' LIMIT 1"));
                $link = $ch['link'];
                if ($link != null) {
                    $d4[] = [['text' => "چنل شماره $by", 'url' => $link], ['text' => "❌ حذف", 'callback_data' => "delc_$okk"]];
                }
            }
            bot('editMessagetext', [
                'chat_id' => $chat_id,
                'message_id' => $message_id,
                'text' => "👇🏻 لیست تمام چنل های قفل

❌ چنل حذف شد .",
                'parse_mode' => "HTML",
                'reply_markup' => json_encode([
                    'inline_keyboard' => $d4
                ])
            ]);
            bot('answercallbackquery', [
                'callback_query_id' => $update->callback_query->id,
                'text' => "✅ چنل حذف شد .",
                'show_alert' => false
            ]);
        }
    }
}

if (strpos($data, "change_status|") !== false) {
    $get_data = explode("|", $data);
    $need_change = esc_col($get_data[1] ?? '', ['silent', 'copy']);
    $messg_id = esc_int($get_data[2] ?? 0);

    if ($need_change === null) {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ درخواست نامعتبر است.",
            'show_alert' => true
        ]);
        exit;
    }

    $need_changed = "true";
    $need_emoji = "✅";
    if ($user[$need_change] == 'false') {
        $need_changed = "true";
        $need_emoji = "✅";
    } elseif ($user[$need_change] == 'true') {
        $need_changed = "false";
        $need_emoji = "❌";
    }

    $connect->query("UPDATE `user` SET `$need_change` = '$need_changed' WHERE `id` = '$from_id'");

    $user = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$from_id' LIMIT 1"));

    if ($user['silent'] == 'false') {
        $silent_mode = "❌";
    } elseif ($user['silent'] == 'true') {
        $silent_mode = "✅";
    }
    if ($user['copy'] == 'false') {
        $copy_mode = "❌";
    } elseif ($user['copy'] == 'true') {
        $copy_mode = "✅";
    }

    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "وضعیت با موفقیت به [$need_emoji] تغییر یافت!",
        'show_alert' => false
    ]);
    if ($messg_id > 0) bot('editMessageReplyMarkup', [
        'chat_id' => $chat_id,
        'message_id' => $messg_id,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "⛔️ بلاک لیست", 'callback_data' => "block_list"]],
                [['text' => "[$silent_mode]", 'callback_data' => "change_status|silent|$messg_id"], ['text' => "😴 حالت سایلنت", 'callback_data' => "change_status|silent|$messg_id"]],
                [['text' => "[$copy_mode]", 'callback_data' => "change_status|copy|$messg_id"], ['text' => "🔰 حالت کپی رایت", 'callback_data' => "change_status|copy|$messg_id"]],
                [['text' => "📅 : $date", 'callback_data' => "none"], ['text' => "🗓 : $ToDay", 'callback_data' => "none"], ['text' => "⏰ : $time", 'callback_data' => "none"]],
            ]
        ])
    ]);
}

if (strpos($data, "answer|") !== false) {
    $get_data = explode("|", $data);
    $msg_id = esc_int($get_data[1] ?? 0);
    $messag_id = esc_int($get_data[2] ?? 0);

    $msg_info = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `messages` WHERE `id` = '$msg_id' LIMIT 1"));
    if (!$msg_info || (string) $msg_info['to'] !== (string) $from_id) {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ این پیام برای شما نیست.",
            'show_alert' => true
        ]);
        exit;
    }

    $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '{$msg_info['from']}' LIMIT 1"));

    $block_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '{$msg_info['from']}' AND `to` = '$from_id' LIMIT 1"));
    if (!$block_check) {

        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "لطفا پیامتان را ارسال کنید.",
            'show_alert' => false
        ]);

        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "☝️ در حال پاسخ دادن به فرستنده این پیام هستی ... ؛ منتظریم بفرستی :)",
            'reply_to_message_id' => $messag_id,
            'reply_markup' => $back
        ]);
        $connect->query("UPDATE `user` SET `step` = 'send_answer|$msg_id' WHERE `id` = '$from_id' LIMIT 1");
    } else {
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "ببخشید! مخاطب پیام بلاکت کرده.",
            'show_alert' => false
        ]);
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id'");
    }
}

if (strpos($data, "block|") !== false) {
    $get_data = explode("|", $data);
    $user_id = esc_int($get_data[1] ?? 0);
    $messg_id = esc_int($get_data[2] ?? 0);
    $messg_id2 = esc_int($get_data[3] ?? 0);

    $already_blocked = mysqli_fetch_assoc(mysqli_query($connect, "SELECT `from` FROM `block_user` WHERE `from` = '$from_id' AND `to` = '$user_id' LIMIT 1"));
    if (!$already_blocked) {
        $connect->query("INSERT INTO `block_user` (`from` , `to`) VALUES ('$from_id' , '$user_id')");
    }

    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "✅ با موفقیت [⚠️ بلاک] شد!",
        'show_alert' => false
    ]);

    if ($messg_id > 0) bot('editMessageReplyMarkup', [
        'chat_id' => $chat_id,
        'message_id' => $messg_id,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "🔐 آزاد سازی", 'callback_data' => "unblock|$user_id|$messg_id"], ['text' => "✍🏻 پاسخ", 'callback_data' => "answer|$messg_id2|$messg_id"]],
                [['text' => "👍 ری اکشن", 'callback_data' => "ansreac|$messg_id2|$messg_id"]],
            ]
        ])
    ]);
}

if (strpos($data, "unblock|") !== false) {
    $get_data = explode("|", $data);
    $user_id = esc_int($get_data[1] ?? 0);
    $messg_id = esc_int($get_data[2] ?? 0);
    $messg_id2 = esc_int($get_data[3] ?? 0);

    $connect->query("DELETE FROM `block_user` WHERE `from` = '$from_id' AND `to` = '$user_id'");

    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "✅ با موفقیت [🔐 آزاد] شد!",
        'show_alert' => false
    ]);

    if ($messg_id > 0) bot('editMessageReplyMarkup', [
        'chat_id' => $chat_id,
        'message_id' => $messg_id,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "⛔️ بلاک", 'callback_data' => "block|$user_id|$messg_id"], ['text' => "✍🏻 پاسخ", 'callback_data' => "answer|$messg_id2|$messg_id"]],
                [['text' => "👍 ری اکشن", 'callback_data' => "ansreac|$messg_id2|$messg_id"]],
            ]
        ])
    ]);
}

if ($data == 'favorite_link') {
    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "💎 لینک دلخواهتو بفرست!",
        'show_alert' => false
    ]);
    bot('deletemessage', [
        'chat_id' => $chat_id,
        'message_id' => $message_id
    ]);
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "💎 آیدی مورد نظر را مانند نمونه ارسال کنید (بیشتر از 4 حرف)

👉 UserName",
        'parse_mode' => 'markdown',
        'reply_markup' => $back
    ]);
    $connect->query("UPDATE `user` SET `step` = 'set_link' WHERE `id` = '$from_id' LIMIT 1");
}

if ($data == 'change_link') {
    $user_link = user_link('it');
    $connect->query("UPDATE `user` SET `link` = '$user_link' WHERE `id` = '$from_id' LIMIT 1");
    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "✅ لینک شما تعویض شد!",
        'show_alert' => false
    ]);
    if ($settings['favorite_link'] == "on") {
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "سلام $first_name هستم ✋️
    
لینک زیر رو لمس کن و هر حرفی که تو دلت هست یا هر انتقادی که نسبت به من داری رو با خیال راحت بنویس و بفرست. بدون اینکه از اسمت باخبر بشم پیامت به من می‌رسه. خودتم می‌تونی امتحان کنی و از بقیه بخوای راحت و ناشناس بهت پیام بفرستن، حرفای خیلی جالبی می‌شنوی! 😉
    
👇👇
https://telegram.me/$usernamebot?start=$user_link",
            'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                    [['text' => "💎 لینک دلخواه", 'callback_data' => "favorite_link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link"]],
                    [['text' => "♻️ لینک یکبار مصرف", 'callback_data' => "One_time_link"]],
                ]
            ])
        ]);
    } else {
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "سلام $first_name هستم ✋️
    
لینک زیر رو لمس کن و هر حرفی که تو دلت هست یا هر انتقادی که نسبت به من داری رو با خیال راحت بنویس و بفرست. بدون اینکه از اسمت باخبر بشم پیامت به من می‌رسه. خودتم می‌تونی امتحان کنی و از بقیه بخوای راحت و ناشناس بهت پیام بفرستن، حرفای خیلی جالبی می‌شنوی! 😉
    
👇👇
https://telegram.me/$usernamebot?start=$user_link",
            'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                    [['text' => "♻️ لینک یکبار مصرف", 'callback_data' => "One_time_link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link"]],
                ]
            ])
        ]);
    }
}

if ($data == 'One_time_link') {
    $Links = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `links` WHERE `id` = '$from_id' LIMIT 1"));
    if ($Links && $Links['id'] == true) {
        $on_time_link = $Links['link'];
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "💎 اطلاعات لینک موقت شما به شرح زیر است:",
            'show_alert' => false
        ]);
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "⚠️ این لینک به مدت 24 ساعت معتبر میباشد!

🖇 لینک یک بار مصرف شما :
https://telegram.me/$usernamebot?start=$on_time_link",
            'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$on_time_link"]],
                    [['text' => "❌ حذف لینک", 'callback_data' => "Delete_Link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link2"]],
                    [['text' => "⬅️ برگشت", 'callback_data' => "back_mylink"]],
                ]
            ])
        ]);
    } elseif (!$Links || $Links['id'] != true) {
        $user_link = user_link('ot');
        $connect->query("INSERT INTO `links` (`id` , `link` , `create_at`) VALUES ('$from_id' , '$user_link' , '$timestamp')");
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "✅ لینک یکبار مصرف شما ساخته شد:",
            'show_alert' => false
        ]);
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "⚠️ این لینک به مدت 24 ساعت معتبر میباشد!

🖇 لینک یک بار مصرف شما :
https://telegram.me/$usernamebot?start=$user_link",
            'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                    [['text' => "❌ حذف لینک", 'callback_data' => "Delete_Link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link2"]],
                    [['text' => "⬅️ برگشت", 'callback_data' => "back_mylink"]],
                ]
            ])
        ]);
    }
}

if ($data == 'change_link2') {
    $connect->query("DELETE FROM `links` WHERE `id` = '$from_id'");
    $user_link = user_link('ot');
    $connect->query("INSERT INTO `links` (`id` , `link` , `create_at`) VALUES ('$from_id' , '$user_link' , '$timestamp')");
    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "✅ لینک شما تعویض شد!",
        'show_alert' => false
    ]);
    bot('editMessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => "⚠️ این لینک به مدت 24 ساعت معتبر میباشد!

🖇 لینک یک بار مصرف شما :
https://telegram.me/$usernamebot?start=$user_link",
        'parse_mode' => 'markdown',
        'disable_web_page_preview' => true,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                [['text' => "❌ حذف لینک", 'callback_data' => "Delete_Link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link2"]],
                [['text' => "⬅️ برگشت", 'callback_data' => "back_mylink"]],
            ]
        ])
    ]);
}

if ($data == 'Delete_Link') {
    $connect->query("DELETE FROM `links` WHERE `id` = '$from_id'");
    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "✅ لینک شما حذف شد!",
        'show_alert' => false
    ]);
    bot('editMessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => "✅ لینک شما حذف شد!",
        'parse_mode' => 'markdown',
        'disable_web_page_preview' => true,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "⬅️ برگشت", 'callback_data' => "back_mylink"]],
            ]
        ])
    ]);
}

if ($data == 'back_mylink') {
    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "⬅️ به صفحه قبل برگشتیم",
        'show_alert' => false
    ]);
    if ($user['link'] != null) {
        $user_link = $user['link'];
    } elseif ($user['link'] == null) {
        $user_link = user_link('it');
        $connect->query("UPDATE `user` SET `link` = '$user_link' WHERE `id` = '$from_id' LIMIT 1");
    }
    if ($settings['favorite_link'] == "on") {
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "سلام $first_name هستم ✋️

لینک زیر رو لمس کن و هر حرفی که تو دلت هست یا هر انتقادی که نسبت به من داری رو با خیال راحت بنویس و بفرست. بدون اینکه از اسمت باخبر بشم پیامت به من می‌رسه. خودتم می‌تونی امتحان کنی و از بقیه بخوای راحت و ناشناس بهت پیام بفرستن، حرفای خیلی جالبی می‌شنوی! 😉

👇👇
https://telegram.me/$usernamebot?start=$user_link",
            'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                    [['text' => "💎 لینک دلخواه", 'callback_data' => "favorite_link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link"]],
                    [['text' => "♻️ لینک یکبار مصرف", 'callback_data' => "One_time_link"]],
                ]
            ])
        ]);
    } else {
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "سلام $first_name هستم ✋️

لینک زیر رو لمس کن و هر حرفی که تو دلت هست یا هر انتقادی که نسبت به من داری رو با خیال راحت بنویس و بفرست. بدون اینکه از اسمت باخبر بشم پیامت به من می‌رسه. خودتم می‌تونی امتحان کنی و از بقیه بخوای راحت و ناشناس بهت پیام بفرستن، حرفای خیلی جالبی می‌شنوی! 😉

👇👇
https://telegram.me/$usernamebot?start=$user_link",
            'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                    [['text' => "♻️ لینک یکبار مصرف", 'callback_data' => "One_time_link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link"]],
                ]
            ])
        ]);
    }
}

if (strpos($data, "change_setting_bot|") !== false) {
    if ($admin['admin'] != $from_id) {
        exit;
    }
    $get_info = explode("|", $data);
    $need_change = esc_col($get_info[1] ?? '', ['main_menu', 'favorite_user', 'help_support', 'charge_account', 'favorite_link']);
    $messg_id = esc_int($get_info[2] ?? 0);

    if ($need_change === null) {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ درخواست نامعتبر است.",
            'show_alert' => true
        ]);
        exit;
    }
    $new_status = "on";
    if ($settings[$need_change] == "on") {
        $new_status = "off";
    } elseif ($settings[$need_change] == "off") {
        $new_status = "on";
    }
    $connect->query("UPDATE `settings` SET `$need_change` = '$new_status'");

    bot('answercallbackquery', [
        'callback_query_id' => $update->callback_query->id,
        'text' => "✅ وضعیت بخش مورد نظر با موفقیت تغییر کرد.",
        'show_alert' => false
    ]);

    $settings = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `settings` LIMIT 1"));

    $status_icons = [
        'on' => '🟢',
        'off' => '🔴',
    ];

    $settings_keys = ['main_menu', 'favorite_user', 'help_support', 'charge_account', 'favorite_link'];

    foreach ($settings_keys as $key) {
        $status_value[$key] = $status_icons[$settings[$key] ?? ''] ?? '⚪️';
    }

    if ($messg_id > 0) bot('editMessageReplyMarkup', [
        'chat_id' => $chat_id,
        'message_id' => $messg_id,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => $status_value['main_menu'], 'callback_data' => "change_setting_bot|main_menu|$messg_id"], ['text' => "🤖 وضعیت ربات", 'callback_data' => "change_setting_bot|main_menu|$messg_id"]],
                [['text' => $status_value['favorite_user'], 'callback_data' => "change_setting_bot|favorite_user|$messg_id"], ['text' => "💌 اتصال به مخاطب دلخواه", 'callback_data' => "change_setting_bot|favorite_user|$messg_id"]],
                [['text' => $status_value['help_support'], 'callback_data' => "change_setting_bot|help_support|$messg_id"], ['text' => "☎️ پشتیبان و راهنما", 'callback_data' => "change_setting_bot|help_support|$messg_id"]],
                [['text' => $status_value['charge_account'], 'callback_data' => "change_setting_bot|charge_account|$messg_id"], ['text' => "💸 شارژ حساب", 'callback_data' => "change_setting_bot|charge_account|$messg_id"]],
                [['text' => $status_value['favorite_link'], 'callback_data' => "change_setting_bot|favorite_link|$messg_id"], ['text' => "💎 لینک دلخواه", 'callback_data' => "change_setting_bot|favorite_link|$messg_id"]],
            ]
        ])
    ]);
}

//===================// تنظیمات درگاه پرداخت //===================//
if (strpos($data, "gw_") === 0) {
    if ($admin['admin'] != $from_id) {
        exit;
    }
    $gw_msg = $message_id;

    if ($data == 'gw_toggle') {
        $new_status = ($gateway['enabled'] === 'on') ? 'off' : 'on';
        $connect->query("UPDATE `gateway` SET `enabled` = '$new_status' LIMIT 1");
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "✅ وضعیت درگاه تغییر کرد.",
            'show_alert' => false
        ]);
    } elseif ($data == 'gw_clear') {
        $connect->query("UPDATE `gateway` SET `enabled` = 'off', `api_key` = NULL, `webhook_secret` = NULL, `base_url` = NULL LIMIT 1");
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "🗑 همه تنظیمات درگاه حذف شد.",
            'show_alert' => true
        ]);
    } elseif ($data == 'gw_set_api_key' || $data == 'gw_set_secret' || $data == 'gw_set_url') {
        $gw_steps = [
            'gw_set_api_key' => ['gw_api_key', 'کلید API'],
            'gw_set_secret'  => ['gw_secret', 'کلید امنیتی اعلان پرداخت'],
            'gw_set_url'     => ['gw_url', 'آدرس سرور درگاه'],
        ];
        $gw_step = $gw_steps[$data];
        $connect->query("UPDATE `user` SET `step` = '" . $gw_step[0] . "' WHERE `id` = '$from_id' LIMIT 1");
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "مقدار «{$gw_step[1]}» را بفرستید.",
            'show_alert' => true
        ]);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "🔹 مقدار «{$gw_step[1]}» را ارسال کنید.\n\nبرای لغو، «🔙 بازگشت» را بزنید.",
            'reply_markup' => $back
        ]);
        exit;
    }

    $gateway = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `gateway` LIMIT 1"));
    if (!$gateway) {
        $gateway = ['enabled' => 'off', 'api_key' => '', 'webhook_secret' => '', 'base_url' => ''];
    }
    bot('editMessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $gw_msg,
        'text' => gw_panel_text($gateway, $web),
        'reply_markup' => gw_panel_keys()
    ]);
}

if ($data == 'block_list') {
    $query = "SELECT * FROM `block_user` WHERE `from` = " . (int) $from_id;
    $result = mysqli_query($connect, $query);
    $fil = mysqli_num_rows($result);
    if ($fil > 0) {
        $counter = 0;
        $d85 = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $counter = $counter;
            $user_to = $row['to'];
            $counter++;
            $d85[] = [
                ['text' => "$counter", 'callback_data' => 'none'],
                ['text' => "⚠️ آزاد کردن", 'callback_data' => "unbl_$user_to"]
            ];
        }
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "⛔️ بلاک لیست شما به شرح زیر است:",
            'show_alert' => false
        ]);
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "⛔️ بلاک لیست شما به شرح زیر است:",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'inline_keyboard' => $d85
            ])
        ]);
    } else {
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "✅ بلاک لیست شما خالی میباشد.",
            'show_alert' => false
        ]);
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "✅ بلاک لیست شما خالی میباشد.",
        ]);
    }
}

if (strpos($data, "unbl_") !== false) {
    $ok = esc_int(str_replace("unbl_", '', $data));
    $blockli = mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = " . (int) $from_id);
    $fil = mysqli_num_rows($blockli);
    if ($fil == 1) {
        $connect->query("DELETE FROM `block_user` WHERE `from` = '$from_id' AND `to` = '$ok'");
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "⛔️ بلاک لیست شما به شرح زیر است:",
            'show_alert' => false
        ]);
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "⛔️ بلاک لیست شما به شرح زیر است:

✅ بلاک لیست شما خالی میباشد.",
        ]);
    } else {
        $connect->query("DELETE FROM `block_user` WHERE `from` = '$from_id' AND `to` = '$ok'");
        $query = "SELECT * FROM `block_user` WHERE `from` = " . (int) $from_id;
        $result = mysqli_query($connect, $query);
        $fil = mysqli_num_rows($result);
        $counter = 0;
        $d85 = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $counter = $counter;
            $user_to = $row['to'];
            $counter++;
            $d85[] = [
                ['text' => "$counter", 'callback_data' => 'none'],
                ['text' => "⚠️ آزاد کردن", 'callback_data' => "unbl_$user_to"]
            ];
        }
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "✅ کاربر آزاد شد.",
            'show_alert' => false
        ]);
        bot('editMessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "⛔️ بلاک لیست شما به شرح زیر است:",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'inline_keyboard' => $d85
            ])
        ]);
    }
}

if (strpos($data, "ansreac|") !== false) {
    $get_data = explode("|", $data);
    $msg_id = esc_int($get_data[1] ?? 0);
    $messag_id = esc_int($get_data[2] ?? 0);

    $msg_info = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `messages` WHERE `id` = '$msg_id' LIMIT 1"));
    if (!$msg_info || (string) $msg_info['to'] !== (string) $from_id) {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ این پیام برای شما نیست.",
            'show_alert' => true
        ]);
        exit;
    }

    $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '{$msg_info['from']}' LIMIT 1"));

    $block_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '{$msg_info['from']}' AND `to` = '$from_id' LIMIT 1"));
    if (!$block_check) {

        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "😎 میخوای به پیام کاربر مورد نظر چه واکنشی نشون بدی؟",
            'show_alert' => false
        ]);

        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "👍 لطفا ری اکشن مورد نظر را برای پاسخ دادن به کاربر انتخاب کنید:",
            'reply_to_message_id' => $messag_id,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "👍", 'callback_data' => "ansreac2|$msg_id|$messag_id|👍"], ['text' => "👎", 'callback_data' => "ansreac2|$msg_id|$messag_id|👎"], ['text' => "❤️", 'callback_data' => "ansreac2|$msg_id|$messag_id|❤️"]],
                    // [['text' => "🔥", 'callback_data' => "ansreac2|$msg_id|$messag_id|🔥"], ['text' => "🥰", 'callback_data' => "ansreac2|$msg_id|$messag_id|🥰"], ['text' => "🤔", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤔"], ['text' => "😨", 'callback_data' => "ansreac2|$msg_id|$messag_id|😨"], ['text' => "👏", 'callback_data' => "ansreac2|$msg_id|$messag_id|👏"]],
                    // [['text' => "😁", 'callback_data' => "ansreac2|$msg_id|$messag_id|😁"], ['text' => "🤬", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤬"], ['text' => "🤩", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤩"], ['text' => "🤷‍♂️", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤷‍♂️"], ['text' => "🤯", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤯"]],
                    // [['text' => "😢", 'callback_data' => "ansreac2|$msg_id|$messag_id|😢"], ['text' => "🤡", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤡"], ['text' => "😍", 'callback_data' => "ansreac2|$msg_id|$messag_id|😍"], ['text' => "🦄", 'callback_data' => "ansreac2|$msg_id|$messag_id|🦄"], ['text' => "😱", 'callback_data' => "ansreac2|$msg_id|$messag_id|😱"]],
                    // [['text' => "🤮", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤮"], ['text' => "🌚", 'callback_data' => "ansreac2|$msg_id|$messag_id|🌚"], ['text' => "🤣", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤣"], ['text' => "💅", 'callback_data' => "ansreac2|$msg_id|$messag_id|💅"], ['text' => "🎉", 'callback_data' => "ansreac2|$msg_id|$messag_id|🎉"]],
                    // [['text' => "👌", 'callback_data' => "ansreac2|$msg_id|$messag_id|👌"], ['text' => "🏆", 'callback_data' => "ansreac2|$msg_id|$messag_id|🏆"], ['text' => "😐", 'callback_data' => "ansreac2|$msg_id|$messag_id|😐"], ['text' => "✍️", 'callback_data' => "ansreac2|$msg_id|$messag_id|✍️"], ['text' => "💩", 'callback_data' => "ansreac2|$msg_id|$messag_id|💩"]],
                    // [['text' => "🥱", 'callback_data' => "ansreac2|$msg_id|$messag_id|🥱"], ['text' => "💋", 'callback_data' => "ansreac2|$msg_id|$messag_id|💋"], ['text' => "😴", 'callback_data' => "ansreac2|$msg_id|$messag_id|😴"], ['text' => "👀", 'callback_data' => "ansreac2|$msg_id|$messag_id|👀"], ['text' => "🕊", 'callback_data' => "ansreac2|$msg_id|$messag_id|🕊"]],
                    // [['text' => "🐳", 'callback_data' => "ansreac2|$msg_id|$messag_id|🐳"], ['text' => "👻", 'callback_data' => "ansreac2|$msg_id|$messag_id|👻"], ['text' => "🎃", 'callback_data' => "ansreac2|$msg_id|$messag_id|🎃"], ['text' => "😈", 'callback_data' => "ansreac2|$msg_id|$messag_id|😈"], ['text' => "🥴", 'callback_data' => "ansreac2|$msg_id|$messag_id|🥴"]],
                    // [['text' => "🌭", 'callback_data' => "ansreac2|$msg_id|$messag_id|🌭"], ['text' => "🎄", 'callback_data' => "ansreac2|$msg_id|$messag_id|🎄"], ['text' => "🤪", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤪"], ['text' => "🤨", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤨"], ['text' => "❤️‍🔥", 'callback_data' => "ansreac2|$msg_id|$messag_id|❤️‍🔥"]],
                    // [['text' => "⚡️", 'callback_data' => "ansreac2|$msg_id|$messag_id|⚡️"], ['text' => "😎", 'callback_data' => "ansreac2|$msg_id|$messag_id|😎"], ['text' => "🤷", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤷"], ['text' => "🍌", 'callback_data' => "ansreac2|$msg_id|$messag_id|🍌"], ['text' => "💯", 'callback_data' => "ansreac2|$msg_id|$messag_id|💯"]],
                    // [['text' => "💔", 'callback_data' => "ansreac2|$msg_id|$messag_id|💔"], ['text' => "🍓", 'callback_data' => "ansreac2|$msg_id|$messag_id|🍓"], ['text' => "🖕", 'callback_data' => "ansreac2|$msg_id|$messag_id|🖕"], ['text' => "😭", 'callback_data' => "ansreac2|$msg_id|$messag_id|😭"], ['text' => "🍾", 'callback_data' => "ansreac2|$msg_id|$messag_id|🍾"]],
                    // [['text' => "👨‍💻", 'callback_data' => "ansreac2|$msg_id|$messag_id|👨‍💻"], ['text' => "🙈", 'callback_data' => "ansreac2|$msg_id|$messag_id|🙈"], ['text' => "🤓", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤓"], ['text' => "🫡", 'callback_data' => "ansreac2|$msg_id|$messag_id|🫡"], ['text' => "😇", 'callback_data' => "ansreac2|$msg_id|$messag_id|😇"]],
                    // [['text' => "🤝", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤝"], ['text' => "☃️", 'callback_data' => "ansreac2|$msg_id|$messag_id|☃️"], ['text' => "💊", 'callback_data' => "ansreac2|$msg_id|$messag_id|💊"], ['text' => "🗿", 'callback_data' => "ansreac2|$msg_id|$messag_id|🗿"], ['text' => "🎅", 'callback_data' => "ansreac2|$msg_id|$messag_id|🎅"]],
                    // [['text' => "🙉", 'callback_data' => "ansreac2|$msg_id|$messag_id|🙉"], ['text' => "🆒", 'callback_data' => "ansreac2|$msg_id|$messag_id|🆒"], ['text' => "👾", 'callback_data' => "ansreac2|$msg_id|$messag_id|👾"], ['text' => "🤷‍♀️", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤷‍♀️"], ['text' => "🙊", 'callback_data' => "ansreac2|$msg_id|$messag_id|🙊"]],
                    // [['text' => "💘", 'callback_data' => "ansreac2|$msg_id|$messag_id|💘"], ['text' => "😘", 'callback_data' => "ansreac2|$msg_id|$messag_id|😘"], ['text' => "🤗", 'callback_data' => "ansreac2|$msg_id|$messag_id|🤗"], ['text' => "😡", 'callback_data' => "ansreac2|$msg_id|$messag_id|😡"]],
                    [['text' => "لغو", 'callback_data' => "cancel"]],
                ]
            ])
        ]);
    } else {
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "ببخشید! مخاطب پیام بلاکت کرده.",
            'show_alert' => false
        ]);
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id'");
    }
}

if (strpos($data, "ansreac2|") !== false) {
    $get_data = explode("|", $data);
    $msg_id = esc_int($get_data[1] ?? 0);
    $messag_id = esc_int($get_data[2] ?? 0);
    $react = in_array($get_data[3] ?? '', ['👍', '👎', '❤️'], true) ? $get_data[3] : null;

    if ($react === null) {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ ری اکشن نامعتبر است.",
            'show_alert' => true
        ]);
        exit;
    }

    $msg_info = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `messages` WHERE `id` = '$msg_id' LIMIT 1"));
    if (!$msg_info || (string) $msg_info['to'] !== (string) $from_id) {
        bot('answercallbackquery', [
            'callback_query_id' => $callback_query_id,
            'text' => "⚠️ این پیام برای شما نیست.",
            'show_alert' => true
        ]);
        exit;
    }

    $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '{$msg_info['from']}' LIMIT 1"));

    $block_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '{$msg_info['from']}' AND `to` = '$from_id' LIMIT 1"));
    if (!$block_check) {

        bot('setMessageReaction', [
            'chat_id' => $msg_info['from'],
            'message_id' => $msg_info['message_id'],
            'reaction' => json_encode([
                [
                    'type' => 'emoji',
                    'emoji' => $react
                ]
            ]),
            'is_big' => false
        ]);

        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "✅ پیام شما (ری اکـشــن) ارســــال شـــد!",
            'show_alert' => false
        ]);

        bot('editmessagetext', [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
            'text' => "پیام شما (ری اکـشــن $react) ارسال شد 😊

چه کاری برات انجام بدم؟",
        ]);
    } else {
        bot('answercallbackquery', [
            'callback_query_id' => $update->callback_query->id,
            'text' => "ببخشید! مخاطب پیام بلاکت کرده.",
            'show_alert' => false
        ]);
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id'");
    }
}

if ($data == "cancel") {
    bot('editmessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => $start,
    ]);
}
//===========================// Send Msg //===========================//
if (preg_match('/^(\/start) (.*)/', $text, $match)) {
    if ($user['id'] != true) {
        $connect->query("INSERT INTO `user` (`id` , `name` , `username` , `create_at` , `update_at`) VALUES ('$from_id' , '" . esc($first_name) . "', '" . esc($username) . "' , '$timestamp' , '$timestamp')");
    }
    $link_send = $match[2];
    if (strpos($link_send, "ot-") === 0) {
        $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `links` WHERE `link` = '$link_send' LIMIT 1"));
        $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '{$user_check['id']}' LIMIT 1"));
    } else {
        $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `link` = '$link_send' LIMIT 1"));
    }
    $user_id = $user_check['id'] ?? 0;
    if ($user_id != $from_id) {
        if ($user_check && $user_check['id'] == true) {
            if ($user_check['silent'] == 'false') {
                $block_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '$user_id' AND `to` = '$from_id' LIMIT 1"));
                if (!$block_check) {
                    bot('sendmessage', [
                        'chat_id' => $chat_id,
                        'text' => "در حال ارسال پیام ناشناس به {$user_check['name']} هستی!

با خیال راحت هر حرف یا انتقادی که تو دلت هست بنویس ، این پیام بصورت کاملا ناشناس ارسال میشه :)",
                        'reply_markup' => $back
                    ]);
                    $connect->query("UPDATE `user` SET `step` = 'send_pm|$user_id' WHERE `id` = '$from_id' LIMIT 1");
                } else {
                    bot('sendmessage', [
                        'chat_id' => $chat_id,
                        'text' => "ببخشید! مخاطب پیام بلاکت کرده.
            
            چه کاری برات انجام بدم؟",
                        'reply_markup' => $home
                    ]);
                    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id'");
                }
            } else {
                bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => "مخاطبت ربات رو خاموش کرده و پیام بهش نرسید!

چه کاری برات انجام بدم؟",
                    'reply_markup' => $home
                ]);
                $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
            }
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => $start,
                'reply_to_message_id' => $message_id,
                'reply_markup' => $home
            ]);
        }
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "اینکه آدم گاهی با خودش حرف بزنه خوبه ، ولی اینجا نمیتونی به خودت پیام ناشناس بفرستی ! :)

چه کاری برات انجام بدم؟",
            'reply_markup' => $home
        ]);
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    }
}
//===========================// block //===========================//
if ($block && mysqli_num_rows($block) > 0) exit();
if ($settings['main_menu'] == "off" and $admin['admin'] != $from_id and $tc == 'private')
    return bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "💎 ربات جهت بروزرسانی خاموش است ! لطفا پیام مجدد ارسال نکنید.",
    ]);
//===========================// join checker //===========================//
if (check_join("$from_id") !== true) {
    is_join("$from_id");
    exit;
}
//===========================// update //===========================//
if ($message && $tc == "private") {
    $connect->query("UPDATE `user` SET `name` = '" . esc($first_name) . "' , `username` = '" . esc($username) . "' , `update_at` = '$timestamp' WHERE `id` = '$from_id' LIMIT 1");
}
//===========================// start //===========================//
if ($text == "/start" and $tc == 'private') {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => $start,
        'reply_to_message_id' => $message_id,
        'reply_markup' => $home
    ]);
    if ($user['id'] != true) {
        $connect->query("INSERT INTO `user` (`id` , `name` , `username` , `create_at` , `update_at`) VALUES ('$from_id' , '" . esc($first_name) . "', '" . esc($username) . "' , '$timestamp' , '$timestamp')");
    }
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    exit;
}

//=======================// معرفی روراست و ارگنشین //=======================//
if (($user['step'] === null || $user['step'] === '' || $user['step'] === 'none') && (strpos($text, 'روراست') !== false or strpos($text, 'RooRast') !== false)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "🤖 روراست چیست؟

«چت ناشناس روراست» یک ربات تلگرامی برای گفتگوی ناشناس است. با آن می‌توانی لینک اختصاصی بگیری و دیگران بدون اینکه بدانند تو کی هستی به تو پیام بفرستند. همچنین می‌توانی به مخاطب خاصت به صورت ناشناس پیام بدهی.

🔹 ساخت لینک ناشناس: /link
🔹 دیدن پیام‌های جدید: /newmsg

💎 روراست یکی از پروژه‌های تیم ارگنشین است.",
    ]);
}
if (($user['step'] === null || $user['step'] === '' || $user['step'] === 'none') && (strpos($text, 'ارگنشین') !== false or strpos($text, 'Argneshin') !== false)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "👥 ارگنشین چیست؟

ارگنشین یک تیم برنامه‌نویسی است که ربات‌های تلگرامی می‌سازد و توسعه می‌دهد. این تیم روی کیفیت، امنیت و حریم خصوصی کاربران تمرکز دارد.

🤖 روراست (چت ناشناس روراست) یکی از پروژه‌های این تیم است.

👨‍💻 سازنده: DevParsi",
    ]);
}
//=======================// back //=======================//
if ($text == '🔙 بازگشت' and $tc == 'private') {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => $start,
        'reply_to_message_id' => $message_id,
        'reply_markup' => $home
    ]);
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    exit;
}
//=======================// Main //=======================//
if ($text == '💌 به مخاطب خاصم وصلم کن' and $tc == 'private') {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "برای اینکه بتونم به مخاطب خاصت بطور ناشناس وصلت کنم، یکی از این ۲ کار رو انجام بده:

راه اول 👈 : یه پیام از اون شخص فوروارد کن!

راه دوم 👈 : آیدی عددی اون شخص رو بفرست!",
        'reply_markup' => $back
    ]);
    $connect->query("UPDATE `user` SET `step` = 'connect' WHERE `id` = '$from_id' LIMIT 1");
}

if ($user['step'] == 'connect' && $tc == 'private' && $text != "🔙 بازگشت" && $text != "/start") {
    $from_ids = esc_int($update->message->forward_from->id ?? 0);
    if ($from_ids != null) {
        $user_id = $from_ids;
        if ($user_id != $from_id) {
            $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$user_id' LIMIT 1"));
            if ($user_check && $user_check['id'] == true) {
                if ($user_check['silent'] == 'false') {
                    $block_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '$user_id' AND `to` = '$from_id' LIMIT 1"));
                    if (!$block_check) {
                        bot('sendmessage', [
                            'chat_id' => $chat_id,
                            'text' => "در حال ارسال پیام ناشناس به {$user_check['name']} هستی!

با خیال راحت هر حرف یا انتقادی که تو دلت هست بنویس ، این پیام بصورت کاملا ناشناس ارسال میشه :)",
                            'reply_markup' => $back
                        ]);
                        $connect->query("UPDATE `user` SET `step` = 'send_pm|$user_id' WHERE `id` = '$from_id' LIMIT 1");
                    } else {
                        bot('sendmessage', [
                            'chat_id' => $chat_id,
                            'text' => "ببخشید! مخاطب پیام بلاکت کرده.

چه کاری برات انجام بدم؟",
                            'reply_markup' => $home
                        ]);
                        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id'");
                    }
                } else {
                    bot('sendmessage', [
                        'chat_id' => $chat_id,
                        'text' => "مخاطبت ربات رو خاموش کرده و پیام بهش نرسید!

چه کاری برات انجام بدم؟",
                        'reply_markup' => $home
                    ]);
                    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
                }
            } elseif (!$user_check || $user_check['id'] != true) {
                bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => "متاسفانه مخاطبت الان عضو ربات نیست!

چطوره یه جوری لینک ربات رو بهش برسونی تا بیاد و عضو بشه؟ مثلا لینک خودت رو بهش بفرستی یا اگه جزء دنبال کننده‌های اینستاگرامته لینکت رو در اینستاگرامت بذاری.

برای دریافت لینک 👈 /link",
                    'reply_markup' => $home
                ]);
                $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
            }
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "اینکه آدم گاهی با خودش حرف بزنه خوبه ، ولی اینجا نمیتونی به خودت پیام ناشناس بفرستی ! :)

چه کاری برات انجام بدم؟",
                'reply_markup' => $home
            ]);
            $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
        }
    } elseif (is_numeric($text)) {
        if ($text != $from_id) {
            $user_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$text' LIMIT 1"));
            if ($user_check && $user_check['id'] == true) {
                if ($user_check['silent'] == 'false') {
                    $block_check = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '$text' AND `to` = '$from_id' LIMIT 1"));
                    if (!$block_check) {
                        bot('sendmessage', [
                            'chat_id' => $chat_id,
                            'text' => "در حال ارسال پیام ناشناس به {$user_check['name']} هستی!

با خیال راحت هر حرف یا انتقادی که تو دلت هست بنویس ، این پیام بصورت کاملا ناشناس ارسال میشه :)",
                            'reply_markup' => $back
                        ]);
                        $connect->query("UPDATE `user` SET `step` = 'send_pm|$text' WHERE `id` = '$from_id' LIMIT 1");
                    } else {
                        bot('sendmessage', [
                            'chat_id' => $chat_id,
                            'text' => "ببخشید! مخاطب پیام بلاکت کرده.

چه کاری برات انجام بدم؟",
                            'reply_markup' => $home
                        ]);
                        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id'");
                    }
                } else {
                    bot('sendmessage', [
                        'chat_id' => $chat_id,
                        'text' => "مخاطبت ربات رو خاموش کرده و پیام بهش نرسید!

چه کاری برات انجام بدم؟",
                        'reply_markup' => $home
                    ]);
                    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id'");
                }
            } elseif (!$user_check || $user_check['id'] != true) {
                bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => "متاسفانه مخاطبت الان عضو ربات نیست!

چطوره یه جوری لینک ربات رو بهش برسونی تا بیاد و عضو بشه؟ مثلا لینک خودت رو بهش بفرستی یا اگه جزء دنبال کننده‌های اینستاگرامته لینکت رو در اینستاگرامت بذاری.

برای دریافت لینک 👈 /link",
                    'reply_markup' => $home
                ]);
                $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
            }
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "اینکه آدم گاهی با خودش حرف بزنه خوبه ، ولی اینجا نمیتونی به خودت پیام ناشناس بفرستی ! :)

چه کاری برات انجام بدم؟",
                'reply_markup' => $home
            ]);
            $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
        }
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "متاسفانه مخاطبت الان عضو ربات نیست!

چطوره یه جوری لینک ربات رو بهش برسونی تا بیاد و عضو بشه؟ مثلا لینک خودت رو بهش بفرستی یا اگه جزء دنبال کننده‌های اینستاگرامته لینکت رو در اینستاگرامت بذاری.

برای دریافت لینک 👈 /link",
            'reply_markup' => $home
        ]);
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    }
}

if (strpos((string) $user['step'], "send_pm|") !== false && $tc == 'private' && $text != "🔙 بازگشت" && strpos($text, "/start") === false) {
    $get_data = explode("|", $user['step']);
    $user_id = esc_int($get_data[1] ?? 0);
    $msg_id = $message_id;
    $type = 'text';
    $file_id = null;

    if (isset($message->video)) {
        $file_id = $message->video->file_id;
        $type = 'video';
    }
    if (isset($message->document)) {
        $file_id = $message->document->file_id;
        $type = 'document';
    }
    if (isset($message->photo)) {
        $photo = $message->photo;
        $file_id = $photo[count($photo) - 1]->file_id;
        $type = 'photo';
    }
    if (isset($message->voice)) {
        $file_id = $message->voice->file_id;
        $type = 'voice';
    }
    if (isset($message->audio)) {
        $file_id = $message->audio->file_id;
        $type = 'audio';
    }
    if (isset($message->sticker)) {
        $file_id = $message->sticker->file_id;
        $type = 'sticker';
    }
    $caption = esc($message->caption ?? '');

    if ($type != "video" && $type != "document" && $type != "photo" && $type != "voice" && $type != "audio" && $type != "sticker") {
        $connect->query("INSERT INTO `messages` (`from` , `to` , `message` , `status` , `message_id` , `time` , `date`) VALUES ('$from_id' , '$user_id' , '$text' , 'unseen' , '$msg_id' , '$time' , '$date')");
    } else {
        $connect->query("INSERT INTO `messages` (`from` , `to` , `message` , `attachment` , `attachment_type` , `status` , `message_id` , `time` , `date`) VALUES ('$from_id' , '$user_id' , '$caption' , '$file_id' , '$type' , 'unseen' , '$msg_id' , '$time' , '$date')");
    }

    $response = bot('sendmessage', [
        'chat_id' => $user_id,
        'text' => "📬 شما یک پیام ناشناس جدید دارید !\nجهت دریافت کلیک کنید 👈 /newmsg",
    ]);

    if (is_object($response) && !empty($response->ok)) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "پیام شما ارسال شد 😊
    
    چه کاری برات انجام بدم؟",
            'reply_markup' => $home
        ]);
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "مخاطبت ربات رو خاموش کرده و پیام بهش نرسید! هروقت دوباره از ربات استفاده کنه پیامت رو میبینه.

چه کاری برات انجام بدم؟",
            'reply_markup' => $home
        ]);
    }
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
}

if (strpos((string) $user['step'], "send_answer|") !== false && $tc == 'private' && $text != "🔙 بازگشت" && $text != "/start") {
    $get_data = explode("|", $user['step']);
    $msg_id = esc_int($get_data[1] ?? 0);
    $msg_info = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `messages` WHERE `id` = '$msg_id' LIMIT 1"));
    if (!$msg_info || (string) $msg_info['to'] !== (string) $from_id) {
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "⚠️ پیام مورد نظر پیدا نشد.",
            'reply_markup' => $home
        ]);
        exit;
    }
    $msg_iiiiidddddd = $message_id;
    $type = 'text';
    $file_id = null;

    if (isset($message->video)) {
        $file_id = $message->video->file_id;
        $type = 'video';
    }
    if (isset($message->document)) {
        $file_id = $message->document->file_id;
        $type = 'document';
    }
    if (isset($message->photo)) {
        $photo = $message->photo;
        $file_id = $photo[count($photo) - 1]->file_id;
        $type = 'photo';
    }
    if (isset($message->voice)) {
        $file_id = $message->voice->file_id;
        $type = 'voice';
    }
    if (isset($message->audio)) {
        $file_id = $message->audio->file_id;
        $type = 'audio';
    }
    if (isset($message->sticker)) {
        $file_id = $message->sticker->file_id;
        $type = 'sticker';
    }
    $caption = esc($message->caption ?? '');

    if ($type != "video" && $type != "document" && $type != "photo" && $type != "voice" && $type != "audio" && $type != "sticker") {
        $connect->query("INSERT INTO `messages` (`from` , `to` , `message` , `status` , `message_id` , `reply_message`  , `time` , `date`) VALUES ('$from_id' , '{$msg_info['from']}' , '$text' , 'unseen' , '$msg_iiiiidddddd' , '{$msg_info['message_id']}' , '$time' , '$date')");
    } else {
        $connect->query("INSERT INTO `messages` (`from` , `to` , `message` , `attachment` , `attachment_type` , `status` , `message_id` , `reply_message`  , `time` , `date`) VALUES ('$from_id' , '{$msg_info['from']}' , '$caption' , '$file_id' , '$type' , 'unseen' , '$msg_iiiiidddddd' , '{$msg_info['message_id']}' , '$time' , '$date')");
    }

    $response = bot('sendmessage', [
        'chat_id' => $msg_info['from'],
        'text' => "📬 شما یک پیام ناشناس جدید دارید !

جهت دریافت کلیک کنید 👈 /newmsg",
    ]);

    if (is_object($response) && !empty($response->ok)) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "پیام شما ارسال شد 😊

چه کاری برات انجام بدم؟",
            'reply_markup' => $home
        ]);
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "مخاطبت ربات رو خاموش کرده و پیام بهش نرسید! هروقت دوباره از ربات استفاده کنه پیامت رو میبینه.

چه کاری برات انجام بدم؟",
            'reply_markup' => $home
        ]);
    }
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
}
//======// لینک ناشناس //======//
if (($text == '📬 لینک ناشناس من' or $text == "/link") and $tc == 'private') {
    if ($user['link'] != null) {
        $user_link = $user['link'];
    } elseif ($user['link'] == null) {
        $user_link = user_link('it');
        $connect->query("UPDATE `user` SET `link` = '$user_link' WHERE `id` = '$from_id' LIMIT 1");
    }
    if ($settings['favorite_link'] == "on") {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "سلام $first_name هستم ✋️

لینک زیر رو لمس کن و هر حرفی که تو دلت هست یا هر انتقادی که نسبت به من داری رو با خیال راحت بنویس و بفرست. بدون اینکه از اسمت باخبر بشم پیامت به من می‌رسه. خودتم می‌تونی امتحان کنی و از بقیه بخوای راحت و ناشناس بهت پیام بفرستن، حرفای خیلی جالبی می‌شنوی! 😉

👇👇
https://telegram.me/$usernamebot?start=$user_link",
            // 'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                    [['text' => "💎 لینک دلخواه", 'callback_data' => "favorite_link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link"]],
                    [['text' => "♻️ لینک یکبار مصرف", 'callback_data' => "One_time_link"]],
                ]
            ])
        ]);
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "سلام $first_name هستم ✋️

لینک زیر رو لمس کن و هر حرفی که تو دلت هست یا هر انتقادی که نسبت به من داری رو با خیال راحت بنویس و بفرست. بدون اینکه از اسمت باخبر بشم پیامت به من می‌رسه. خودتم می‌تونی امتحان کنی و از بقیه بخوای راحت و ناشناس بهت پیام بفرستن، حرفای خیلی جالبی می‌شنوی! 😉

👇👇
https://telegram.me/$usernamebot?start=$user_link",
            'parse_mode' => 'markdown',
            'disable_web_page_preview' => true,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "↗️ اشتراک گذاری لینک", 'url' => "http://t.me/share/url?url=https://telegram.me/$usernamebot?start=$user_link"]],
                    [['text' => "♻️ لینک یکبار مصرف", 'callback_data' => "One_time_link"], ['text' => "🔄 تغییر لینک", 'callback_data' => "change_link"]],
                ]
            ])
        ]);
    }
}
//======// مدیریت حساب //======//
if ($text == '👤 مدیریت حساب' and $tc == 'private') {
    if ($settings['charge_account'] == "on") {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "👤 برای مدیریت حساب خود از منوی زیر اقدام کنید 👇",
            'parse_mode' => 'markdown',
            'reply_markup' => $manage_account
        ]);
    } else {
        if ($user['silent'] == 'false') {
            $silent_mode = "❌";
        } elseif ($user['silent'] == 'true') {
            $silent_mode = "✅";
        }
        if ($user['copy'] == 'false') {
            $copy_mode = "❌";
        } elseif ($user['copy'] == 'true') {
            $copy_mode = "✅";
        }
        $block_list_num = mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '$from_id'"));
        $id = bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "👤 اطلاعات حساب شما (`$from_id`) به شرح زیر میباشد:

✏️ نام شما: $first_name
💎 آیدی عددی شما: $from_id
💴 موجودی شما: " . number_format((float) $user['amount']) . "
⛔️ بلاک لیست شما: $block_list_num",
            'reply_to_message_id' => $message_id,
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "⛔️ بلاک لیست", 'callback_data' => "block_list"]],
                    [['text' => "[$silent_mode]", 'callback_data' => "change_status|silent"], ['text' => "😴 حالت سایلنت", 'callback_data' => "change_status|silent"]],
                    [['text' => "[$copy_mode]", 'callback_data' => "change_status|copy"], ['text' => "🔰 حالت کپی رایت", 'callback_data' => "change_status|copy"]],
                    [['text' => "📅 : $date", 'callback_data' => "none"], ['text' => "🗓 : $ToDay", 'callback_data' => "none"], ['text' => "⏰ : $time", 'callback_data' => "none"]],
                ]
            ])
        ]);
        $id = bot_msg_id($id);
        if ($id > 0) bot('editMessageReplyMarkup', [
            'chat_id' => $chat_id,
            'message_id' => $id,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "⛔️ بلاک لیست", 'callback_data' => "block_list"]],
                    [['text' => "[$silent_mode]", 'callback_data' => "change_status|silent|$id"], ['text' => "😴 حالت سایلنت", 'callback_data' => "change_status|silent|$id"]],
                    [['text' => "[$copy_mode]", 'callback_data' => "change_status|copy|$id"], ['text' => "🔰 حالت کپی رایت", 'callback_data' => "change_status|copy|$id"]],
                    [['text' => "📅 : $date", 'callback_data' => "none"], ['text' => "🗓 : $ToDay", 'callback_data' => "none"], ['text' => "⏰ : $time", 'callback_data' => "none"]],
                ]
            ])
        ]);
    }
}
//======// اطلاعات حساب //======//
if ($text == '👤 اطلاعات حساب' and $tc == 'private') {
    if ($user['silent'] == 'false') {
        $silent_mode = "❌";
    } elseif ($user['silent'] == 'true') {
        $silent_mode = "✅";
    }
    if ($user['copy'] == 'false') {
        $copy_mode = "❌";
    } elseif ($user['copy'] == 'true') {
        $copy_mode = "✅";
    }
    $block_list_num = mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `block_user` WHERE `from` = '$from_id'"));
    $id = bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "👤 اطلاعات حساب شما (`$from_id`) به شرح زیر میباشد:

✏️ نام شما: $first_name
💎 آیدی عددی شما: $from_id
💴 موجودی شما: " . number_format((float) $user['amount']) . "
⛔️ بلاک لیست شما: $block_list_num",
        'reply_to_message_id' => $message_id,
        'parse_mode' => 'Markdown',
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "⛔️ بلاک لیست", 'callback_data' => "block_list"]],
                [['text' => "[$silent_mode]", 'callback_data' => "change_status|silent"], ['text' => "😴 حالت سایلنت", 'callback_data' => "change_status|silent"]],
                [['text' => "[$copy_mode]", 'callback_data' => "change_status|copy"], ['text' => "🔰 حالت کپی رایت", 'callback_data' => "change_status|copy"]],
                [['text' => "📅 : $date", 'callback_data' => "none"], ['text' => "🗓 : $ToDay", 'callback_data' => "none"], ['text' => "⏰ : $time", 'callback_data' => "none"]],
            ]
        ])
    ]);
    $id = bot_msg_id($id);
    if ($id > 0) bot('editMessageReplyMarkup', [
        'chat_id' => $chat_id,
        'message_id' => $id,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "⛔️ بلاک لیست", 'callback_data' => "block_list"]],
                [['text' => "[$silent_mode]", 'callback_data' => "change_status|silent|$id"], ['text' => "😴 حالت سایلنت", 'callback_data' => "change_status|silent|$id"]],
                [['text' => "[$copy_mode]", 'callback_data' => "change_status|copy|$id"], ['text' => "🔰 حالت کپی رایت", 'callback_data' => "change_status|copy|$id"]],
                [['text' => "📅 : $date", 'callback_data' => "none"], ['text' => "🗓 : $ToDay", 'callback_data' => "none"], ['text' => "⏰ : $time", 'callback_data' => "none"]],
            ]
        ])
    ]);
}
//======// لینک شخصی //======//
if ($user['step'] == 'set_link' && $tc == 'private' && $text != "🔙 بازگشت" && $text != "/start") {
    if (preg_match('/^(?!_)(?!.*_$)[a-zA-Z]+(?:[_a-zA-Z0-9]+)*$/', $text)) {
        if (strlen($text) >= 4) {
            if (strlen($text) > $start_token) {
                $check_id = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `link` = '$text' LIMIT 1"));
                if (!$check_id || $check_id['link'] != true) {
                    bot('sendmessage', [
                        'chat_id' => $chat_id,
                        'text' => "✅ شما آیدی $text را با موفقیت دریافت کردید!",
                        'reply_to_message_id' => $message_id,
                        'reply_markup' => $back
                    ]);
                    $connect->query("UPDATE `user` SET `link` = '$text' , `step` = 'none' WHERE id = '$from_id' LIMIT 1");
                } elseif ($check_id['link'] == true) {
                    bot('sendmessage', [
                        'chat_id' => $chat_id,
                        'text' => "⚠️ آیدی مورد نظر آزاد نیست!",
                        'reply_to_message_id' => $message_id,
                        'reply_markup' => $back
                    ]);
                }
            } elseif (strlen($text) <= $start_token) {
                $check_id = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `link` = '$text' LIMIT 1"));
                if (!$check_id || $check_id['link'] != true) {
                    $amount_buy_id = (($start_token - strlen($text)) + 1) * $token_amount;
                    $amount_buy_id_show = number_format($amount_buy_id);
                    if ($user['amount'] >= $amount_buy_id) {
                        bot('sendmessage', [
                            'chat_id' => $chat_id,
                            'text' => "✅ شما آیدی $text را با موفقیت به مبلغ $amount_buy_id_show تومان خریداری کردید!",
                            'reply_to_message_id' => $message_id,
                            'reply_markup' => $back
                        ]);
                        $connect->query("UPDATE `user` SET `link` = '$text' , `amount` = `amount` - $amount_buy_id , `step` = 'none' WHERE id = '$from_id' LIMIT 1");
                    } else {
                        bot('sendmessage', [
                            'chat_id' => $chat_id,
                            'text' => "⚠️ برای دریافت این آیدی نیاز به $amount_buy_id_show تومان موجودی دارید!",
                            'reply_to_message_id' => $message_id,
                            'reply_markup' => json_encode([
                                'inline_keyboard' => [
                                    [['text' => "💳 پرداخت $amount_buy_id_show تومان 💎", 'url' => "$web/pay/?amount=$amount_buy_id&user_id=$from_id"]],
                                ]
                            ])
                        ]);
                        bot('sendmessage', [
                            'chat_id' => $chat_id,
                            'text' => $start,
                            'reply_to_message_id' => $message_id,
                            'reply_markup' => $back
                        ]);
                    }
                } elseif ($check_id['link'] == true) {
                    bot('sendmessage', [
                        'chat_id' => $chat_id,
                        'text' => "⚠️ آیدی مورد نظر آزاد نیست!",
                        'reply_to_message_id' => $message_id,
                        'reply_markup' => $back
                    ]);
                }
            }
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "❗️ حداقل باید 4 حرف وارد کنید.",
                'reply_to_message_id' => $message_id,
                'reply_markup' => $back
            ]);
        }
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "❗️ آیدی نامعتبر.",
            'reply_to_message_id' => $message_id,
            'reply_markup' => $back
        ]);
    }
}
//======// شارژ حساب //======//
if ($text == '💳 شارژ حساب' and $tc == 'private') {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "👇🏻 برای افزایش موجودی حساب مبلغ موردنظر خود را به تومان وارد نمایید

❗️ توجه کنید که مبلغ را به عدد وارد کنید و حداقل میتوانید $hadaddfuns و حداکثر $maxaddfuns تومان حساب خود را شارژ کنید",
        'parse_mode' => 'markdown',
        'reply_markup' => $back
    ]);
    $connect->query("UPDATE `user` SET `step` = 'pay' WHERE `id` = '$from_id' LIMIT 1");
}

if ($user['step'] == 'pay' && $tc == 'private' && $text != "🔙 بازگشت" && $text != "/start") {
    if ($gateway['enabled'] !== 'on' || empty($gateway['api_key']) || empty($gateway['base_url'])) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "⚠️ درگاه پرداخت موقتا غیرفعال است. لطفا بعدا تلاش کنید.",
            'reply_markup' => $home
        ]);
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    } elseif (is_numeric($text) && (int) $text >= (int) $hadaddfuns && (int) $text <= (int) $maxaddfuns) {
        $ntext = number_format($text);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => '⏳ در حال ساخت فاکتور پرداخت ...',
            'reply_markup' => $home
        ]);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "✅ فاکتور افزایش موجودی با مبلغ $ntext تومان با موفقیت برای شما ساخته شد

👇🏻 پرای پرداخت کافیست از دکمه زیر استفاده کنید",
            'reply_to_message_id' => $message_id,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "💳 پرداخت $ntext تومان 💎", 'url' => "$web/pay/?amount=$text&user_id=$from_id"]],
                ]
            ])
        ]);
        $connect->query("UPDATE user SET step = 'none' WHERE id = '$from_id' LIMIT 1");
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "❗️ خطا ، پیام شما دارای عدد ورودی نادرست است
👇🏻 برای افزایش موجودی حساب مبلغ موردنظر خود را به تومان وارد نمایید

💡 توجه کنید که مبلغ را به عدد وارد کنید و حداقل میتوانید $hadaddfuns و حداکثر $maxaddfuns تومان حساب خود را شارژ کنید",
            'reply_to_message_id' => $message_id,
        ]);
    }
}
//======// راهنما و پشتیبانی //======//
if ($text == '📚 راهنما و پشتیبانی ☎️' and $tc == 'private') {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "👇 گزینه مورد نظر را از منوی زیر انتخاب کنید",
        'parse_mode' => 'markdown',
        'reply_markup' => $help_support
    ]);
}
if ($text == '/time' and $tc == 'private' and $admin['admin'] == $from_id) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "$timestamp",
    ]);
}
//======// پیام جدید //======//
if ($text == '/newmsg' and $tc == 'private') {
    $tg_message_id = $message_id;
    $query = "SELECT * FROM `messages` WHERE `to` = '$from_id' AND `status` = 'unseen' LIMIT 10";
    $result = mysqli_query($connect, $query);
    $newmsg_count = mysqli_num_rows($result);
    $total_messages = mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `messages` WHERE `to` = '$from_id' AND `status` = 'unseen'"));

    if ($newmsg_count > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $message_text = $row['message'];
            $message_id = $row['id'];
            $message_from = $row['from'];
            $message_msgid = $row['message_id'];
            $message_reply_to = $row['reply_message'];
            $message_attachment = $row['attachment'];
            $message_attachment_type = $row['attachment_type'];
            $user_from = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$message_from' LIMIT 1"));
            if (!$user_from) {
                $user_from = ['copy' => 'false'];
            }

            if ($message_attachment == null && $message_attachment_type == null) {

                $id = bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => $message_text,
                    'protect_content' => ($user_from['copy'] === 'true'),
                    'reply_to_message_id' => $message_reply_to,
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [['text' => "⛔️ بلاک", 'callback_data' => "block|$message_from"], ['text' => "✍🏻 پاسخ", 'callback_data' => "answer|$message_id"]],
                            [['text' => "👍 ری اکشن", 'callback_data' => "ansreac|$message_id"]],
                        ]
                    ])
                ]);
                $id = bot_msg_id($id);
                if ($id > 0) bot('editMessageReplyMarkup', [
                    'chat_id' => $chat_id,
                    'message_id' => $id,
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [['text' => "⛔️ بلاک", 'callback_data' => "block|$message_from|$id|$message_id"], ['text' => "✍🏻 پاسخ", 'callback_data' => "answer|$message_id|$id"]],
                            [['text' => "👍 ری اکشن", 'callback_data' => "ansreac|$message_id|$id"]],
                        ]
                    ])
                ]);
            } else {
                $id = bot('send' . $message_attachment_type, [
                    'chat_id' => $chat_id,
                    "$message_attachment_type" => $message_attachment,
                    'caption' => $message_text,
                    'protect_content' => ($user_from['copy'] === 'true'),
                    'reply_to_message_id' => $message_reply_to,
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [['text' => "⛔️ بلاک", 'callback_data' => "block|$message_from"], ['text' => "✍🏻 پاسخ", 'callback_data' => "answer|$message_id"]],
                            [['text' => "👍 ری اکشن", 'callback_data' => "ansreac|$message_id"]],
                        ]
                    ])
                ]);
                $id = bot_msg_id($id);
                if ($id > 0) bot('editMessageReplyMarkup', [
                    'chat_id' => $chat_id,
                    'message_id' => $id,
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [['text' => "⛔️ بلاک", 'callback_data' => "block|$message_from|$id|$message_id"], ['text' => "✍🏻 پاسخ", 'callback_data' => "answer|$message_id|$id"]],
                            [['text' => "👍 ری اکشن", 'callback_data' => "ansreac|$message_id|$id"]],
                        ]
                    ])
                ]);
            }

            bot('sendmessage', [
                'chat_id' => $message_from,
                'text' => "این پیامت ☝️ رو دید!",
                'reply_to_message_id' => $message_msgid,
            ]);

            mysqli_query($connect, "UPDATE `messages` SET `status` = 'seen' WHERE `id` = '$message_id'");
        }
        if ($total_messages >= 10) {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "✅ 10 تا از $total_messages پیام جدید شما ارسال شد.",
                'parse_mode' => 'markdown',
            ]);
        }
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "پیام نخونده‌ای نداری !

چطوره با زدن این دستور 👈 /link لینک خودت رو بگیری و به دوستات یا گروه‌ها بفرستی تا بتونند بهت پیام ناشناس بفرستند؟ 😊",
            'parse_mode' => 'markdown',
        ]);
    }
    // شناسه پیام تلگرام را برمی‌گردانیم تا بقیه بخش‌ها خراب نشوند.
    $message_id = $tg_message_id;
}

//===========================// panel admin //===========================//
if (($text == '/panel' || $text == '👤 پنل مدیریت 👤' || $text == 'برگشت 🔙') && $tc == 'private' && $admin['admin'] == $from_id) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "👋 ادمین عزیز به پنل مدیریت ربات خوش آمدید.",
        'reply_markup' => $admin_panel
    ]);
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    exit;
}
//===========================// Admin Section //===========================//
if (($text == "👤 بخش کاربران") && $admin['admin'] == $from_id && $tc == "private") {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "❕️ به بخش مدیریت کاربران خوش آمدید

لطفا از بین گزینه های زیر انتخاب کنید.",
        'reply_markup' => $user_section
    ]);
}

if (($text == "💬 بخش ارسال") && $admin['admin'] == $from_id && $tc == "private") {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "❕️ به بخش مدیریت پیام های همگانی خوش آمدید

لطفا از بین گزینه های زیر انتخاب کنید.",
        'reply_markup' => $send_section
    ]);
}

if (($text == "🤖 تنظیمات ربات") && $admin['admin'] == $from_id && $tc == "private") {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "❕️ به بخش مدیریت ربات خوش آمدید

لطفا از بین گزینه های زیر انتخاب کنید.",
        'reply_markup' => $setting_section
    ]);
}
//===================// تنظیمات درگاه پرداخت //===================//
if ($text == "💳 تنظیمات درگاه" and $tc == 'private' and $admin['admin'] == $from_id) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => gw_panel_text($gateway, $web),
        'reply_markup' => gw_panel_keys()
    ]);
}
if ($user['step'] == 'gw_api_key' && $tc == 'private' && $admin['admin'] == $from_id) {
    $gw_val = esc(trim((string) $message->text));
    $connect->query("UPDATE `gateway` SET `api_key` = '$gw_val' LIMIT 1");
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    bot('deletemessage', ['chat_id' => $chat_id, 'message_id' => $message_id]);
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "✅ کلید API ذخیره شد.",
        'reply_markup' => $setting_section
    ]);
}
if ($user['step'] == 'gw_secret' && $tc == 'private' && $admin['admin'] == $from_id) {
    $gw_val = esc(trim((string) $message->text));
    $connect->query("UPDATE `gateway` SET `webhook_secret` = '$gw_val' LIMIT 1");
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    bot('deletemessage', ['chat_id' => $chat_id, 'message_id' => $message_id]);
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "✅ کلید امنیتی ذخیره شد.",
        'reply_markup' => $setting_section
    ]);
}
if ($user['step'] == 'gw_url' && $tc == 'private' && $admin['admin'] == $from_id) {
    $gw_val = trim((string) $message->text);
    if (strpos($gw_val, 'https://') !== 0) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "⚠️ آدرس باید با https:// شروع شود. دوباره بفرستید.",
            'reply_markup' => $back
        ]);
    } else {
        $gw_val = esc(rtrim($gw_val, '/'));
        $connect->query("UPDATE `gateway` SET `base_url` = '$gw_val' LIMIT 1");
        $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
        bot('deletemessage', ['chat_id' => $chat_id, 'message_id' => $message_id]);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "✅ آدرس سرور ذخیره شد.",
            'reply_markup' => $setting_section
        ]);
    }
}
//====================// آمار ربات //====================//
if ($text == '📊 آمار ربات 📊' and $tc == 'private' and $admin['admin'] == $from_id) {
    $alluser = mysqli_num_rows(mysqli_query($connect, "select `id` from `user`"));
    $allblock = mysqli_num_rows(mysqli_query($connect, "select `id` from `block`"));
    $load = @sys_getloadavg();
    $load0 = (is_array($load) && isset($load[0])) ? $load[0] : '0';

    $server_ping = '0';
    $serverIP = gethostbyname(gethostname());
    $starttime = microtime(true);
    $socket = @fsockopen($serverIP, 80, $errno, $errstr, 3);
    $stoptime  = microtime(true);
    if ($socket) {
        fclose($socket);
        $server_ping = round(($stoptime - $starttime) * 1000, 2);
    }
    $mem = number_format(memory_get_usage());
    $ver = phpversion();
    $ip_add = $_SERVER['SERVER_ADDR'] ?? '';
    $domain = $_SERVER['SERVER_NAME'] ?? '';
    $onlineUsers = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `update_at` > $timestamp - 60")) ?: 0);
    $onlineUsers1 = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `update_at` > $timestamp - 86400")) ?: 0);
    $onlineUsers2 = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `update_at` > $timestamp - 604800")) ?: 0);
    $onlineUsers3 = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `update_at` > $timestamp - 2592000")) ?: 0);
    $hourlyUsers = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `create_at` > $timestamp - 3600")) ?: 0);
    $dailyUsers = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `create_at` > $timestamp - 86400")) ?: 0);
    $weeklyUsers = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `create_at` > $timestamp - 604800")) ?: 0);
    $monthlyUsers = number_format(mysqli_num_rows(mysqli_query($connect, "SELECT * FROM `user` WHERE `create_at` > $timestamp - 2592000")) ?: 0);
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "📊 آمار ربات شما به شرح زیر است:

━━━━━━━━━━━━━━━━━
👥 <b>تعداد کاربران :</b> <code>$alluser</code>
⛔️ <b>کاربران مسدود :</b> <code>$allblock</code>
        
💎 <b>فعالیت کاربران ربات شما به شرح زیر میباشد</b> 👇
        
🟢 <b>کاربران آنلاین :</b> <code>$onlineUsers</code> 
🕛 <b>24 ساعت گذشته :</b> <code>$onlineUsers1</code> 
📅 <b>7 روز گذشته :</b> <code>$onlineUsers2</code> 
🗓 <b>31 روز گذشته :</b> <code>$onlineUsers3</code>
        
💎 <b>آمار کاربران جدید ربات شما به شرح زیر میباشد</b> 👇
        
🕛 <b>24 ساعت گذشته:</b> <code>$dailyUsers</code> 
📅 <b>7 روز گذشته:</b> <code>$weeklyUsers</code>
🗓 <b>31 روز گذشته:</b> <code>$monthlyUsers</code>
━━━━━━━━━━━━━━━━━
📶 <b>Server Ping :</b> <code>$server_ping</code>
🎛 <b>LoadAvg :</b> <code>$load0</code>
        
📍 <b>IP Address :</b> <code>$ip_add</code>
🗂 <b>Memory Usage :</b> <code>$mem</code>
        
💯 <b>PHP Version :</b> <code>$ver</code>
━━━━━━━━━━━━━━━━━
        
🌐 <b>Domain :</b> <code>$domain</code>",
        'parse_mode' => "HTML",
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "📅 : $date", 'callback_data' => "none"], ['text' => "🗓 : $ToDay", 'callback_data' => "none"], ['text' => "⏰ : $time", 'callback_data' => "none"]],
            ]
        ])
    ]);
}
//===================// تغییر وضعیت ربات //===================//
if ($text == "💎 وضعیت ربات" and $tc == 'private' and $admin['admin'] == $from_id) {
    $id = bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "💎 به بخش مدیریت وضعیت ربات خوش آمدید!

👈 با استفاده از این بخش میتونید بخش های مختلف ربات رو خاموش و روشن کنید:",
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => get_status('main_menu'), 'callback_data' => "change_setting_bot|main_menu"], ['text' => "🤖 وضعیت ربات", 'callback_data' => "change_setting_bot|main_menu"]],
                [['text' => get_status('favorite_user'), 'callback_data' => "change_setting_bot|favorite_user"], ['text' => "💌 اتصال به مخاطب دلخواه", 'callback_data' => "change_setting_bot|favorite_user"]],
                [['text' => get_status('help_support'), 'callback_data' => "change_setting_bot|help_support"], ['text' => "☎️ پشتیبان و راهنما", 'callback_data' => "change_setting_bot|help_support"]],
                [['text' => get_status('charge_account'), 'callback_data' => "change_setting_bot|charge_account"], ['text' => "💸 شارژ حساب", 'callback_data' => "change_setting_bot|charge_account"]],
                [['text' => get_status('favorite_link'), 'callback_data' => "change_setting_bot|favorite_link"], ['text' => "💎 لینک دلخواه", 'callback_data' => "change_setting_bot|favorite_link"]],
            ]
        ])
    ]);
    $id = bot_msg_id($id);
    if ($id > 0) bot('editMessageReplyMarkup', [
        'chat_id' => $chat_id,
        'message_id' => $id,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => get_status('main_menu'), 'callback_data' => "change_setting_bot|main_menu|$id"], ['text' => "🤖 وضعیت ربات", 'callback_data' => "change_setting_bot|main_menu|$id"]],
                [['text' => get_status('favorite_user'), 'callback_data' => "change_setting_bot|favorite_user|$id"], ['text' => "💌 اتصال به مخاطب دلخواه", 'callback_data' => "change_setting_bot|favorite_user|$id"]],
                [['text' => get_status('help_support'), 'callback_data' => "change_setting_bot|help_support|$id"], ['text' => "☎️ پشتیبان و راهنما", 'callback_data' => "change_setting_bot|help_support|$id"]],
                [['text' => get_status('charge_account'), 'callback_data' => "change_setting_bot|charge_account|$id"], ['text' => "💸 شارژ حساب", 'callback_data' => "change_setting_bot|charge_account|$id"]],
                [['text' => get_status('favorite_link'), 'callback_data' => "change_setting_bot|favorite_link|$id"], ['text' => "💎 لینک دلخواه", 'callback_data' => "change_setting_bot|favorite_link|$id"]],
            ]
        ])
    ]);
}
//===================// مدیریت قفل ها //===================//
if ($text == "📣 مدیریت قفل ها") {
    if ($admin['admin'] == $from_id) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "❗️ به بخش تنظیم چنل های قفل خوش آمدید.

💯 برای حذف چنل، از بخش لیست چنل چنل مورد نظر را حذف کنید .",
            'parse_mode' => "HTML",
            'reply_markup' => $manage_channel
        ]);
    }
}
//=====// افزودن چنل //=====//
if ($text == "➕ افزودن چنل") {
    if ($admin['admin'] == $from_id) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "لطفا نوع چنلی که میخواهید اضافه کنید را از کیبورد انتخاب کنید :",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'keyboard' => [
                    [['text' => "عمومی"], ['text' => "خصوصی"]],
                    [['text' => "👤 پنل مدیریت 👤"]],
                ],
                'resize_keyboard' => true
            ])
        ]);
        $connect->query("UPDATE user SET step = 'addch1' WHERE id = '$from_id' LIMIT 1");
    }
}
//=====// چنل عمومی //=====//
if ($text == "عمومی" && $user['step'] == "addch1") {
    if ($admin['admin'] == $from_id) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "لطفا یوزرنیم چنل عمومی را بدون @ ارسال کنید ( ربات را قبل ارسال بر ان چنل آدمین کرده باشید )",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'keyboard' => [
                    [['text' => "👤 پنل مدیریت 👤"]],
                ],
                'resize_keyboard' => true
            ])
        ]);
        $connect->query("UPDATE user SET step = 'addchpub' WHERE id = '$from_id' LIMIT 1");
    }
}
if ($user['step'] == "addchpub" && $text != "👤 پنل مدیریت 👤") {
    if ($admin['admin'] == $from_id) {
        $textt = str_replace("@", '', $text);
        $texttt = esc("@" . $textt);
        $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM channels WHERE idoruser = '$texttt' LIMIT 1"));
        if (!$ch || $ch['link'] == null) {
            $admini = getChatstats("@$textt", API_KEY);
            if ($admini == true) {
                $linkk = "https://t.me/$textt";
                $connect->query("INSERT INTO channels (idoruser , link) VALUES ('$texttt', '$linkk')");
                bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => "چنل @$textt با موفقیت افزوده شد .",
                    'parse_mode' => "HTML",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            [['text' => "➕ افزودن چنل"]],
                            [['text' => "👤 پنل مدیریت 👤"], ['text' => "📚 لیست چنل ها"]],
                        ],
                        'resize_keyboard' => true
                    ])
                ]);
                $connect->query("UPDATE user SET step = 'addch1' WHERE id = '$from_id' LIMIT 1");
            } else {
                bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => "خطا ! ربات بر چنل @$textt آدمین نیست !

ابتدا ربات را ادمین و سپس ارسال کنید تا افزوده شود.",
                    'parse_mode' => "HTML",
                ]);
            }
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "خطا ! قبلا چنلی با این ایدی ثبت شده !

لطفا دوباره ارسال فرمایید :",
                'parse_mode' => "HTML",
            ]);
        }
    }
}
//=====// چنل خصوصی //=====//
if ($text == "خصوصی" && $user['step'] == "addch1") {
    if ($admin['admin'] == $from_id) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "لطفا آیدی عددی چنل خصوصی را ارسال کنید .
نمونه ایدی عددی چنل : 
-1009876262727
ربات را قبل ارسال حتما ادمین کرده باشید.",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'keyboard' => [
                    [['text' => "👤 پنل مدیریت 👤"]],
                ],
                'resize_keyboard' => true
            ])
        ]);
        $connect->query("UPDATE user SET step = 'addcpr' WHERE id = '$from_id' LIMIT 1");
    }
}
if ($user['step'] == "addcpr" && $text != "👤 پنل مدیریت 👤" && !$data) {
    if ($admin['admin'] == $from_id) {
        $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM channels WHERE idoruser = '" . esc($text) . "' LIMIT 1"));
        if (!$ch || $ch['link'] == null) {
            $admini = getChatstats($text, API_KEY);
            if (strpos($text, "-100") !== false && $admini == true) {
                bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => "لطفا لینک خصوصی دعوت را ارسال کنید :",
                    'parse_mode' => "HTML",
                    'reply_markup' => json_encode([
                        'keyboard' => [
                            [['text' => "👤 پنل مدیریت 👤"]],
                        ],
                        'resize_keyboard' => true
                    ])
                ]);
                $connect->query("UPDATE user SET step2 = '" . esc($text) . "' WHERE id = '$from_id' LIMIT 1");
                $connect->query("UPDATE user SET step = 'addchpr1' WHERE id = '$from_id' LIMIT 1");
            } else {
                bot('sendmessage', [
                    'chat_id' => $chat_id,
                    'text' => "خطا ! ربات بر چنل $text آدمین نیست و یا ایدی ارسالی حاوی -100 نیست.

ابتدا ربات را ادمین و سپس ارسال کنید تا افزوده شود.",
                    'parse_mode' => "HTML",
                ]);
            }
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "خطا ! قبلا چنلی با این ایدی ثبت شده !

لطفا دوباره ارسال فرمایید :",
                'parse_mode' => "HTML",
            ]);
        }
    }
}
if ($user['step'] == "addchpr1" && $text != "👤 پنل مدیریت 👤" && !$data) {
    if ($admin['admin'] == $from_id) {
        if (strpos($text, "://t.me/") !== false) {
            $idus = esc((string) $user['step2']);
            $connect->query("INSERT INTO channels (idoruser , link) VALUES ('$idus', '" . esc($text) . "')");
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "چنل با موفقیت افزوده شد .",
                'parse_mode' => "HTML",
                'reply_markup' => json_encode([
                    'keyboard' => [
                        [['text' => "➕ افزودن چنل"]],
                        [['text' => "👤 پنل مدیریت 👤"], ['text' => "📚 لیست چنل ها"]],
                    ],
                    'resize_keyboard' => true
                ])
            ]);
            $connect->query("UPDATE user SET step = 'addch1' WHERE id = '$from_id' LIMIT 1");
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "خطا! لینک ارسالی اشتباه است !

لطفا دوباره ارسال کنید:",
                'parse_mode' => "HTML",
            ]);
        }
    }
}
//=====// لیست چنل ها //=====//
if ($text == "📚 لیست چنل ها") {
    if ($admin['admin'] == $from_id) {
        $chs = mysqli_query($connect, "select idoruser from channels");
        $fil = mysqli_num_rows($chs);
        if ($fil != 0) {
            while ($row = mysqli_fetch_assoc($chs)) {
                $ar[] = $row["idoruser"];
            }
            for ($i = 0; $i < $fil; $i++) {

                $by = $i + 1;
                $okk = $ar[$i];
                $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM channels WHERE idoruser = '$okk' LIMIT 1"));
                $link = $ch['link'];
                if ($link != null) {
                    $d4[] = [['text' => "چنل شماره $by", 'url' => $link], ['text' => "❌ حذف", 'callback_data' => "delc_$okk"]];
                }
            }
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "👇🏻 لیست تمام چنل های قفل",
                'parse_mode' => "HTML",
                'reply_markup' => json_encode([
                    'inline_keyboard' => $d4
                ])
            ]);
        } else {
            bot('sendmessage', [
                'chat_id' => $chat_id,
                'text' => "❌ هیچ چنل قفلی تنظیم نشده.",
                'parse_mode' => "HTML",
            ]);
        }
    }
}
//===================// مدیریت ادمین ها //===================//
if ($text == "👤 مدیریت ادمین ها" and $tc == 'private' and ($admin['admin'] == $from_id)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "❗️ به بخش تنظیم ادمین خوش آمدید.

💯 برای حذف ادمین، از بخش لیست ادمین . ادمین مورد نظر را حذف کنید .",
        'parse_mode' => "HTML",
        'reply_markup' => $manage_admin
    ]);
}
//=====// افزودن ادمین //=====//
if ($text == "➕ افزودن ادمین"  and $tc == 'private' and ($admin['admin'] == $creator)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "لطفا آیدی عددی فرد موردنظر را وارد نمایید ✅",
        'parse_mode' => "HTML",
        'reply_markup' => json_encode([
            'keyboard' => [
                [['text' => "👤 پنل مدیریت 👤"]],
            ],
            'resize_keyboard' => true,
            'input_field_placeholder' => "$from_id"

        ])
    ]);
    $connect->query("UPDATE user SET step = 'addadmin' WHERE id = '$from_id' LIMIT 1");
}
if ($user['step'] == "addadmin" && $text != "👤 پنل مدیریت 👤"  and $tc == 'private' and ($admin['admin'] == $from_id) && preg_match('/^\d{5,20}$/', (string) $text)) {
    $ad = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM admin WHERE admin = '$text' LIMIT 1"));
    if (!$ad || $ad['admin'] == null) {
        $connect->query("INSERT INTO admin (admin) VALUES ('" . esc_int($text) . "')");
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "کاربر $text با موفقیت افزوده شد .",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'keyboard' => [
                    [['text' => "➕ افزودن ادمین"]],
                    [['text' => "👤 پنل مدیریت 👤"], ['text' => "📚 لیست ادمین ها"]],
                ],
                'resize_keyboard' => true,
                'input_field_placeholder' => "$from_id"

            ])
        ]);
        $connect->query("UPDATE user SET step = 'none' WHERE id = '$from_id' LIMIT 1");
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "ایدی عددی کاربر <code>$text</code> در لیست ادمین ها وجود دارد",
            'parse_mode' => "HTML",
        ]);
        $connect->query("UPDATE user SET step = 'none' WHERE id = '$from_id' LIMIT 1");
    }
}
//=====// لیست ادمین ها //=====//
if ($text == '📚 لیست ادمین ها' and $tc == 'private' and ($admin['admin'] == $from_id)) {
    $chs = mysqli_query($connect, "select admin from admin");
    $fil = mysqli_num_rows($chs);
    if ($fil != 0) {
        while ($row = mysqli_fetch_assoc($chs)) {
            $ar[] = $row["admin"];
        }
        for ($i = 0; $i < $fil; $i++) {

            $by = $i + 1;
            $okk = $ar[$i];
            $ch = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM admin WHERE admin = '$okk' LIMIT 1"));
            $link = $ch['admin'];
            if ($link != null) {
                $d4[] = [['text' => "$link", 'callback_data' => 'ok'], ['text' => "❌ حذف", 'callback_data' => "delad_$okk"]];
            }
        }
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "👇🏻 لیست تمام ادمین ها",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'inline_keyboard' => $d4
            ])
        ]);
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "❌ هیچ ادمینی  تنظیم نشده.",
            'parse_mode' => "HTML",
        ]);
    }
}
//===================// افزایش موجودی کاربر //===================//
if ($text == '➕ افزایش موجودی' and $tc == 'private' and ($admin['admin'] == $from_id)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "💵 لطفا در خط اول ایدی فرد و در خط دوم میزان موجودی را وارد کنید

267785153
5000",
        'reply_markup' => $backpanel
    ]);
    $connect->query("UPDATE `user` SET `step` = 'addamount' WHERE `id` = '$from_id' LIMIT 1");
}

if ($user['step'] == 'addamount' && $tc == 'private' && $admin['admin'] == $from_id) {
    $lines = preg_split('/\r\n|\r|\n/', trim((string) ($message->text ?? '')));
    $target_id = esc_int($lines[0] ?? 0);
    $target_amount = (int) convert((string) ($lines[1] ?? ''));
    $target_user = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$target_id' LIMIT 1"));
    if ($target_user && $target_amount > 0) {
        $new_amount = (float) $target_user['amount'] + $target_amount;
        $connect->query("UPDATE `user` SET `amount` = '$new_amount' WHERE `id` = '$target_id' LIMIT 1");
        bot('sendmessage', [
            'chat_id' => $target_id,
            'text' => "`✅ مقدار $target_amount تومان در تاریخ $date ساعت $time با موفقیت از #مدیریت دریافت شد.`",
            'parse_mode' => 'Markdown',
        ]);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "انتقال موجودی با موفقیت انجام شد ✅",
        ]);
        if (!empty($settings['addfunslog'])) {
            bot('sendmessage', [
                'chat_id' => '@' . ltrim((string) $settings['addfunslog'], '@'),
                'text' => "💰 اهدای پول از طرف #مدیر
$from_id
[$from_id](tg://user?id=$from_id)

اطلاعات 👇👇

مبلغ :  $target_amount تومان
آیدی کاربر : [$target_id](tg://user?id=$target_id)
میزان موجودی فعلی کاربر : $new_amount تومان
توسط ادمین : $from_id | $first_name",
                'parse_mode' => 'Markdown',
            ]);
        }
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "⚠️ متاسفانه موفق به پیدا کردن اطلاعات کاربر فوق نشدم! لطفا در وارد کردن آیدی عددی دقت کنید!",
        ]);
    }
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
}
//===================// کاهش موجودی کاربر //===================//
if ($text == '➖ کاهش موجودی' and $tc == 'private' and ($admin['admin'] == $from_id)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "💵 لطفا در خط اول ایدی فرد و در خط دوم میزان موجودی را وارد کنید

267785153
5000",
        'reply_markup' => $backpanel
    ]);
    $connect->query("UPDATE `user` SET `step` = 'removeamount' WHERE `id` = '$from_id' LIMIT 1");
}

if ($user['step'] == 'removeamount' && $tc == 'private' && $admin['admin'] == $from_id) {
    $lines = preg_split('/\r\n|\r|\n/', trim((string) ($message->text ?? '')));
    $target_id = esc_int($lines[0] ?? 0);
    $target_amount = (int) convert((string) ($lines[1] ?? ''));
    $target_user = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM `user` WHERE `id` = '$target_id' LIMIT 1"));
    if ($target_user && $target_amount > 0) {
        $new_amount = (float) $target_user['amount'] - $target_amount;
        if ($new_amount < 0) {
            $new_amount = 0;
        }
        $connect->query("UPDATE `user` SET `amount` = '$new_amount' WHERE `id` = '$target_id' LIMIT 1");
        bot('sendmessage', [
            'chat_id' => $target_id,
            'text' => "`⚠️ مقدار $target_amount تومان در تاریخ $date ساعت $time توسط #مدیریت از حساب شما کسر شد!`",
            'parse_mode' => 'Markdown',
        ]);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "انتقال موجودی با موفقیت انجام شد ✅",
        ]);
        if (!empty($settings['addfunslog'])) {
            bot('sendmessage', [
                'chat_id' => '@' . ltrim((string) $settings['addfunslog'], '@'),
                'text' => "💰 کاهش موجودی از طرف #مدیر
$from_id
[$from_id](tg://user?id=$from_id)

مشخصات 👇👇

مبلغ :  $target_amount تومان
آیدی کاربر : [$target_id](tg://user?id=$target_id)
میزان موجودی فعلی کاربر : $new_amount تومان
توسط ادمین : $from_id | $first_name",
                'parse_mode' => 'Markdown',
            ]);
        }
    } else {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "⚠️ متاسفانه موفق به پیدا کردن اطلاعات کاربر فوق نشدم! لطفا در وارد کردن آیدی عددی دقت کنید!",
        ]);
    }
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
}
//===================// بخش همگانی //===================//
if ($text == '💬 پیام همگانی' and $tc == 'private' and $admin['admin'] == $from_id) {
    if ($send['admin'] == null) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "👨🏻‍💻 لطفا متن یا رسانه خود را ارسال کنید [میتواند شامل عکس باشد]  همچنین میتوانید رسانه را همراه با کپشن [متن چسبیده به رسانه ارسال کنید]",
            'reply_markup' => $backpanel
        ]);
        $connect->query("UPDATE `user` SET `step` = 'sendtoall' WHERE `id` = '$from_id' LIMIT 1");
    } else {
        $tddd = $send['sended'];
        $users = mysqli_query($connect, "select id from `user`");
        $fil = mysqli_num_rows($users);
        $tfrigh = $fil - $tddd;
        $min = Takhmin($tfrigh);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "❌ خطا برای انجام عملیات همگانی

ادمین زیر اقدام به همگانی کرده و هنوز همگانی به اتمام نرسیده ، لطفا تا پایان همگانی قبلی صبر کنید .",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "👤 {$send['sended']}", 'callback_data' => "none"]],
                    [['text' => "🔹 تعداد افراد ارسال شده : $tddd", 'callback_data' => "none"]],
                    [['text' => "🔸 زمان تخمینی ارسال : $min دقیقه (باقیمانده)", 'callback_data' => "none"]],
                ]
            ])
        ]);
    }
}
if ($text == '↗️ فوروارد همگانی' and $tc == 'private' and $admin['admin'] == $from_id) {
    if ($send['admin'] == null) {
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "👨🏻‍💻 لطفا پیام خود را فوروارد کنید [پیام فوروارد شده میتوانید از شخص یا کانال باشد]",
            'reply_markup' => $backpanel
        ]);
        $connect->query("UPDATE `user` SET `step` = 'fortoall' WHERE `id` = '$from_id' LIMIT 1");
    } else {
        $tddd = $send['sended'];
        $users = mysqli_query($connect, "select id from `user`");
        $fil = mysqli_num_rows($users);
        $tfrigh = $fil - $tddd;
        $min = Takhmin($tfrigh);
        bot('sendmessage', [
            'chat_id' => $chat_id,
            'text' => "❌ خطا برای انجام عملیات همگانی

ادمین زیر اقدام به همگانی کرده و هنوز همگانی به اتمام نرسیده ، لطفا تا پایان همگانی قبلی صبر کنید .",
            'parse_mode' => "HTML",
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => "👤 {$send['sended']}", 'callback_data' => "none"]],
                    [['text' => "🔹 تعداد افراد ارسال شده : $tddd", 'callback_data' => "none"]],
                    [['text' => "🔸 زمان تخمینی ارسال : $min دقیقه (باقیمانده)", 'callback_data' => "none"]],
                ]
            ])
        ]);
    }
}
//===================// بلاک آنبلاک //===================//
if ($text == '⚠️ مسدود کردن' and $tc == 'private' and $admin['admin'] == $from_id) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "👨🏻‍💻 لطفا شناسه کاربری فرد را ارسال کنید",
        'reply_markup' => $backpanel
    ]);
    $connect->query("UPDATE `user` SET `step` = 'block' WHERE `id` = '$from_id' LIMIT 1");
}
if ($text == '❌ حذف مسدودیت' and $tc == 'private' and $admin['admin'] == $from_id) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "👨🏻‍💻 لطفا شناسه کاربری فرد را ارسال کنید",
        'reply_markup' => $backpanel
    ]);
    $connect->query("UPDATE `user` SET `step` = 'unblock' WHERE `id` = '$from_id' LIMIT 1");
}
//===========================// admin step //===========================//
if ($user['step'] == 'block' && $tc == 'private' && $admin['admin'] == $from_id && preg_match('/^\d{5,20}$/', (string) $text)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "✅ فرد با موفقیت مسدود شد",
    ]);
    $connect->query("INSERT IGNORE INTO `block` (`id`) VALUES ('" . esc_int($text) . "')");
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
}
if ($user['step'] == 'unblock' && $tc == 'private' && $admin['admin'] == $from_id && preg_match('/^\d{5,20}$/', (string) $text)) {
    bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "✅ فرد با موفقیت لغو مسدود شد",
    ]);
    $connect->query("DELETE FROM `block` WHERE `id` = '" . esc_int($text) . "'");
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
}
//===========================// همگانی //===========================//
if ($user['step'] == 'sendtoall' && $tc == 'private' && $admin['admin'] == $from_id) {
    $photo = null;
    if (isset($message->photo) && is_array($message->photo) && count($message->photo) > 0) {
        $photo = $message->photo[count($message->photo) - 1]->file_id;
    }
    $raw_text = (string) ($message->text ?? '');
    $raw_caption = (string) ($message->caption ?? '');
    $users = mysqli_query($connect, "select id from `user`");
    $fil = mysqli_num_rows($users);
    $min = Takhmin($fil);
    $tddd = $send['sended'];
    $id = bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "📣 <i>پیام به صف ارسال قرار گرفت !</i>

✅ <b>بعد از اتمام ارسال، به شما اطلاع داده میشود.</b>

👥 تعداد اعضای ربات: <code>$fil</code> نفر

🔹 تعداد افراد ارسال شده در دکمه شیشه ای زیر، قابل مشاهده است ( خودکار ادیت میشود )",
        'parse_mode' => "HTML",
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "🔹 تعداد افراد ارسال شده : $tddd", 'callback_data' => "none"]],
                [['text' => "🚀 زمان تخمینی ارسال : $min دقیقه (باقیمانده)", 'callback_data' => "none"]],
            ]
        ])
    ]);
    $msgid22 = bot_msg_id($id);
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    $connect->query("UPDATE `sendall` SET `step` = 'send' , `admin` = '$from_id' , `messageid` = '$msgid22' , `text` = '" . esc($raw_text . $raw_caption) . "' , `chat` = '" . esc($photo ?? '') . "' LIMIT 1");
}
if ($user['step'] == 'fortoall' && $tc == 'private' && $admin['admin'] == $from_id) {
    $users = mysqli_query($connect, "select id from `user`");
    $fil = mysqli_num_rows($users);
    $min = Takhmin($fil);
    $tddd = $send['sended'];
    $id = bot('sendmessage', [
        'chat_id' => $chat_id,
        'text' => "📣 <i>پیام به صف فوروارد قرار گرفت !</i>

✅ <b>بعد از اتمام فوروارد، به شما اطلاع داده میشود.</b>
        
👥 تعداد اعضای ربات: <code>$fil</code> نفر

🔹 تعداد افراد ارسال شده در دکمه شیشه ای زیر، قابل مشاهده است ( خودکار ادیت میشود )",
        'parse_mode' => "HTML",
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [['text' => "🔹 تعداد افراد ارسال شده : $tddd", 'callback_data' => "none"]],
                [['text' => "🚀 زمان تخمینی ارسال : $min دقیقه (باقیمانده)", 'callback_data' => "none"]],
            ]
        ])
    ]);
    $msgid22 = bot_msg_id($id);
    $connect->query("UPDATE `user` SET `step` = 'none' WHERE `id` = '$from_id' LIMIT 1");
    $connect->query("UPDATE `sendall` SET `step` = 'forward' , `admin` = '$from_id' , `messageid` = '$msgid22' , `text` = '$message_id' , `chat` = '$chat_id' LIMIT 1");
}
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/
