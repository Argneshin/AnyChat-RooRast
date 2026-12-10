<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
$today = strtotime('today');
$weekAgo = time() - 7 * 86400;
layout_start('داشبورد', $user);
?>
<h2>داشبورد</h2>
<h3>کاربران</h3>
<div class="grid">
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}users"); ?></div><div class="l">کل کاربران</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}users WHERE created_at >= ?", [$today]); ?></div><div class="l">جدید امروز</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}users WHERE created_at >= ?", [$weekAgo]); ?></div><div class="l">جدید این هفته</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}users WHERE is_banned = 1"); ?></div><div class="l">مسدود</div></div>
</div>
<h3>پیام‌ها</h3>
<div class="grid">
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}messages"); ?></div><div class="l">کل پیام‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}messages WHERE created_at >= ?", [$today]); ?></div><div class="l">پیام‌های امروز</div></div>
</div>
<h3>لینک‌ها</h3>
<div class="grid">
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}links"); ?></div><div class="l">کل لینک‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}links WHERE is_active = 1"); ?></div><div class="l">لینک‌های فعال</div></div>
</div>
<h3>گزارش‌ها</h3>
<div class="grid">
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}reports"); ?></div><div class="l">کل گزارش‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}reports WHERE handled = 0"); ?></div><div class="l">بررسی‌نشده</div></div>
</div>
<h3>پرداخت‌ها</h3>
<div class="grid">
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}star_payments"); ?></div><div class="l">تراکنش‌های Stars</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COALESCE(SUM(amount),0) FROM {p}star_payments"); ?></div><div class="l">مجموع مبلغ</div></div>
</div>
<h3>سیستم</h3>
<div class="grid">
  <div class="stat"><div class="n"><?php echo H::e((string) H::setting('last_cron_at', '—')); ?></div><div class="l">آخرین Cron</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}broadcast_campaigns"); ?></div><div class="l">کمپین‌های Broadcast</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}audit_logs"); ?></div><div class="l">Audit Logs</div></div>
</div>
<p style="margin-top:20px">
  <a class="btn" href="users.php">کاربران</a>
  <a class="btn btn-secondary" href="messages.php">پیام‌ها</a>
  <a class="btn btn-secondary" href="reports.php">گزارش‌ها</a>
  <a class="btn btn-secondary" href="logs.php">لاگ‌ها</a>
  <a class="btn btn-secondary" href="audit.php">Audit</a>
  <a class="btn btn-secondary" href="roles.php">نقش‌ها</a>
  <a class="btn btn-secondary" href="settings.php">تنظیمات</a>
  <a class="btn btn-secondary" href="payments.php">پرداخت‌ها</a>
  <a class="btn btn-secondary" href="broadcasts.php">Broadcast</a>
</p>
<?php layout_end(); ?>
