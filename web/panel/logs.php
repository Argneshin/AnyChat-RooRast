<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
$perPage = 50;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$total = (int) Db::value("SELECT COUNT(*) FROM {p}logs");
$rows = Db::all("SELECT * FROM {p}logs ORDER BY id DESC LIMIT $perPage OFFSET $offset");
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
<?php
$totalPages = (int) ceil($total / $perPage);
if ($totalPages > 1):
?>
<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
<?php for ($i = 1; $i <= $totalPages; $i++): ?>
<a class="btn <?php echo $i === $page ? '' : 'btn-secondary'; ?>" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
