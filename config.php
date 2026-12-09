<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
https://t.me/DevParsi [maker]
https://t.me/Argneshin [team]
*/

// تنظیمات پیش‌فرض. نصب‌کننده فایل config.local.php را می‌سازد و این مقادیر را بازنویسی می‌کند.
$config = [
    'bot' => [
        'token'    => '',
        'username' => '',
        'name_fa'  => 'راست‌چت',
        'name_en'  => 'RastChat',
    ],
    'db' => [
        'host'   => 'localhost',
        'port'   => 3306,
        'name'   => '',
        'user'   => '',
        'pass'   => '',
        'prefix' => 'rc_',
    ],
    'web' => [
        // آدرس کامل پوشه v2 روی دامنه، بدون / در آخر. نصب‌کننده خودکار پر می‌کند.
        'base'           => '',
        'session_name'   => 'rastchat_sid',
        'panel_path'     => '/web/panel',
        'login_max_age'  => 86400,
    ],
    'admin' => [
        // آیدی عددی ادمین‌های ربات
        'ids' => [],
    ],
    'limits' => [
        'slug_min'            => 4,
        'slug_max'            => 32,
        'username_changes'    => 3,
        'whisper_per_hour'    => 20,
        'spam_count'          => 5,
        'spam_window'         => 300,
        'spam_block_minutes'  => 30,
        'resend_cooldown'     => 30,
        'media_group_max'     => 10,
        'message_max_len'     => 4000,
        'report_per_day'      => 20,
    ],
    'stars' => [
        'enabled' => true,
        'price'   => 50, // تعداد استارز برای معافیت
        'days'    => 30,
    ],
    'brand' => [
        'pearl'      => '#FFFDF9',
        'warm_pearl' => '#F7F1E9',
        'orange'     => '#F58220',
        'deep'       => '#D95B16',
        'apricot'    => '#FFB66D',
        'ink'        => '#292723',
        'charcoal'   => '#45413C',
        'gray'       => '#8F8981',
        'border'     => '#E9E1D8',
        'surface'    => '#F5F1EC',
        'success'    => '#27845D',
        'warning'    => '#C98222',
        'error'      => '#C9473D',
        'info'       => '#397CB8',
        'domain'     => 'RRast.ir',
        'footer'     => '𝐂𝐨𝐩𝐲𝐫𝐢𝐠𝐡𝐭 © 𝐀𝐫𝐠𝐧𝐞𝐬𝐡𝐢𝐧 · 𝐍𝐨 𝐌𝐚𝐠𝐢𝐜, 𝐍𝐨 𝐓𝐫𝐢𝐜𝐤𝐬, 𝐉𝐮𝐬𝐭 𝐃𝐞𝐯𝐏𝐚𝐫𝐬𝐢 & 𝐂𝐨𝐟𝐟𝐞𝐞',
    ],
];

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
