<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rid'])) {
    if (!H::csrfCheck($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    Db::run("UPDATE {p}reports SET handled = 1 WHERE id = ?", [(int) $_POST['rid']]);
    H::redirect(H::base() . '/web/panel/reports.php');
}
$rows = Db::all("SELECT * FROM {p}reports ORDER BY id DESC LIMIT 100");
layout_start('گزارش‌ها', $user);
?>
<h2>گزارش‌ها</h2>
<table class="table">
<tr><th>#</th><th>گزارش‌دهنده</th><th>پیام</th><th>دلیل</th><th>وضعیت</th><th>عمل</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo (int) $r['reporter_id']; ?></td>
<td><?php echo (int) $r['message_id']; ?></td>
<td><?php echo H::e((string) $r['reason']); ?></td>
<td><?php echo (int) $r['handled'] === 1 ? '✅' : '⏳'; ?></td>
<td>
<?php if ((int) $r['handled'] === 0): ?>
<form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>"><input type="hidden" name="rid" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-secondary" type="submit">انجام شد</button></form>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php layout_end(); ?>
