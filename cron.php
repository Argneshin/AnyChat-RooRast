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
H::runCron();
echo "cron ok\n";