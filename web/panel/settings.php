<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
if (!H::hasPermission((int) $user['id'], 'settings.edit')) {
    http_response_code(403);
    exit('دسترسی ندارید.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!H::csrfCheck($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    $keys = ['bot_enabled', 'filter_adult', 'report_channel', 'welcome_text', 'maintenance_text', 'filter_words', 'sponsor_channel', 'sponsor_ad_text', 'sponsor_ad_link'];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            H::setSetting($k, (string) $_POST[$k]);
        }
    }
    Audit::log((int) $user['id'], 'settings_update', 'settings', null, 'success', '', ['keys' => $keys]);
    H::redirect(H::base() . '/web/panel/settings.php?ok=1');
}
layout_start('تنظیمات', $user);
?>
<h2>تنظیمات ربات</h2>
<?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">ذخیره شد.</div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
<label>ربات فعال است؟</label>
<select name="bot_enabled">
  <option value="1" <?php echo H::setting('bot_enabled', '1') === '1' ? 'selected' : ''; ?>>بله</option>
  <option value="0" <?php echo H::setting('bot_enabled', '1') === '0' ? 'selected' : ''; ?>>خیر</option>
</select>
<label>فیلتر ۱۸+</label>
<select name="filter_adult">
  <option value="1" <?php echo H::setting('filter_adult', '1') === '1' ? 'selected' : ''; ?>>روشن</option>
  <option value="0" <?php echo H::setting('filter_adult', '1') === '0' ? 'selected' : ''; ?>>خاموش</option>
</select>
<label>کانال گزارش‌ها (chat_id)</label>
<input name="report_channel" value="<?php echo H::e((string) H::setting('report_channel', '')); ?>">
<label>متن خوش‌آمد (سرور)</label>
<textarea name="welcome_text" rows="3" style="width:100%"><?php echo H::e((string) H::setting('welcome_text', '')); ?></textarea>
<label>متن حالت تعمیر</label>
<input name="maintenance_text" value="<?php echo H::e((string) H::setting('maintenance_text', '')); ?>">
<label>کلمات فیلتر (با کاما)</label>
<input name="filter_words" value="<?php echo H::e((string) H::setting('filter_words', '')); ?>">
<label>کانال اسپانسر (chat_id یا @username)</label>
<input name="sponsor_channel" value="<?php echo H::e((string) H::setting('sponsor_channel', '')); ?>">
<label>متن تبلیغ اسپانسر</label>
<textarea name="sponsor_ad_text" rows="3" style="width:100%"><?php echo H::e((string) H::setting('sponsor_ad_text', '')); ?></textarea>
<label>لینک تبلیغ اسپانسر</label>
<input name="sponsor_ad_link" value="<?php echo H::e((string) H::setting('sponsor_ad_link', '')); ?>">
<button type="submit">ذخیره</button>
</form>
<?php layout_end(); ?>
