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
require_once __DIR__ . '/Rbac.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/MigrationRunner.php';
require_once __DIR__ . '/Broadcast.php';

H::boot($config);
// Security headers (best-effort, only if headers not yet sent)
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
}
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
        // Versioned migrations
        try {
            MigrationRunner::ensureTable();
            MigrationRunner::register('0001', 'initial_schema', function () { Schema::install(); Schema::defaults(); });
            MigrationRunner::register('0002', 'rbac_tables', function () { Schema::seedRbac(); });
            MigrationRunner::runPending();
        } catch (Throwable $e) {
            error_log('migration runner failed: ' . $e->getMessage());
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
