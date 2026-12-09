<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
$rows = Db::all("SELECT id, uid, username, display_name, is_banned, created_at FROM {p}users ORDER BY id DESC LIMIT 100");
layout_start('کاربران', $user);
?>
<h2>کاربران</h2>
<table class="table">
<tr><th>آیدی</th><th>UID</th><th>نام</th><th>یوزرنیم</th><th>وضعیت</th><th>تاریخ</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><code><?php echo H::e($r['uid']); ?></code></td>
<td><?php echo H::e((string) ($r['display_name'] ?? '')); ?></td>
<td><?php echo H::e((string) ($r['username'] ?? '')); ?></td>
<td><?php echo (int) $r['is_banned'] === 1 ? '⛔️' : '✅'; ?></td>
<td><?php echo date('Y-m-d', (int) $r['created_at']); ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php layout_end(); ?>
