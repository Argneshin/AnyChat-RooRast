<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/
require_once __DIR__ . '/core/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('cli only');
}
$lock = fopen(__DIR__ . '/.cron.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "cron already running\n";
    exit(0);
}
try {
    H::runCron();
    echo "cron ok\n";
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}