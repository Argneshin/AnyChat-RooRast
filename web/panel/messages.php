<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$total = (int) Db::value("SELECT COUNT(*) FROM {p}messages");
$rows = Db::all("SELECT m.id, m.from_id, m.to_id, m.body, m.seen, m.created_at, u.display_name FROM {p}messages m LEFT JOIN {p}users u ON u.id = m.from_id ORDER BY m.id DESC LIMIT $perPage OFFSET $offset");
layout_start('پیام‌ها', $user);
?>
<h2>پیام‌ها</h2>
<table class="table">
<tr><th>#</th><th>از</th><th>به</th><th>متن</th><th>دیده</th><th>تاریخ</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo H::e((string) ($r['display_name'] ?? $r['from_id'])); ?></td>
<td><?php echo (int) $r['to_id']; ?></td>
<td><?php echo H::e(mb_substr((string) $r['body'], 0, 60)); ?></td>
<td><?php echo (int) $r['seen'] === 1 ? '✅' : '—'; ?></td>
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
