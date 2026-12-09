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
// کارهای دوره‌ای: رفع بن موقت
Db::run("UPDATE {p}users SET is_banned = 0, ban_until = NULL WHERE is_banned = 1 AND ban_until IS NOT NULL AND ban_until <= ?", [time()]);
// پاکسازی spam قدیمی
Db::run("DELETE FROM {p}spam WHERE created_at < ?", [time() - 86400]);
// پاکسازی session های منقضی
Db::run("DELETE FROM {p}sessions WHERE expires_at < ?", [time()]);
echo "cron ok\n";
