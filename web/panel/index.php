<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
layout_start('داشبورد', $user);
?>
<h2>داشبورد</h2>
<div class="grid">
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}users"); ?></div><div class="l">کاربران</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}messages"); ?></div><div class="l">پیام‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}links"); ?></div><div class="l">لینک‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}reports WHERE handled=0"); ?></div><div class="l">گزارش‌های باز</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}blocks"); ?></div><div class="l">بلاک‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}channels"); ?></div><div class="l">کانال‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}plaques"); ?></div><div class="l">پلاک‌ها</div></div>
  <div class="stat"><div class="n"><?php echo (int) Db::value("SELECT COUNT(*) FROM {p}star_payments"); ?></div><div class="l">پرداخت‌ها</div></div>
</div>
<p style="margin-top:20px">
  <a class="btn" href="users.php">کاربران</a>
  <a class="btn btn-secondary" href="messages.php">پیام‌ها</a>
  <a class="btn btn-secondary" href="reports.php">گزارش‌ها</a>
  <a class="btn btn-secondary" href="logs.php">لاگ‌ها</a>
  <a class="btn btn-secondary" href="settings.php">تنظیمات</a>
</p>
<?php layout_end(); ?>
