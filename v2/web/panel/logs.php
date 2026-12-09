<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
$rows = Db::all("SELECT * FROM {p}logs ORDER BY id DESC LIMIT 200");
layout_start('لاگ‌ها', $user);
?>
<h2>لاگ‌ها</h2>
<table class="table">
<tr><th>#</th><th>کنش</th><th>کاربر</th><th>ip</th><th>تاریخ</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo H::e((string) $r['action']); ?></td>
<td><?php echo (int) ($r['actor_id'] ?? 0); ?></td>
<td><?php echo H::e((string) ($r['ip'] ?? '')); ?></td>
<td><?php echo date('Y-m-d H:i', (int) $r['created_at']); ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php layout_end(); ?>
