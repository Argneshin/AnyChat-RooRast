<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * راه‌اندازی مشترک برای وب، ربات و کرون.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$config = require __DIR__ . '/../config.php';

require_once __DIR__ . '/Db.php';
require_once __DIR__ . '/Telegram.php';
require_once __DIR__ . '/Helpers.php';
require_once __DIR__ . '/Lang.php';
require_once __DIR__ . '/Schema.php';

H::boot($config);
Telegram::boot((string) ($config['bot']['token'] ?? ''));

$dbReady = false;
if (!empty($config['db']['name'])) {
    try {
        Db::boot($config['db']);
        $dbReady = true;
        try {
            Schema::migrate();
        } catch (Throwable $e) {
            error_log('schema migrate failed: ' . $e->getMessage());
        }
    } catch (Throwable $e) {
        error_log('DB boot failed: ' . $e->getMessage());
    }
}

/** آیا نصب کامل است؟ */
function rastchat_installed(): bool
{
    global $dbReady;
    if (!$dbReady) {
        return false;
    }
    try {
        $n = Db::value(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?",
            [Db::prefix() . 'users']
        );
        return (int) $n > 0;
    } catch (Throwable $e) {
        return false;
    }
}
