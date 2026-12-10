<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
if (!H::hasPermission((int) $user['id'], 'audit.view')) {
    http_response_code(403);
    exit('دسترسی ندارید.');
}
$action = trim((string) ($_GET['action'] ?? ''));
$actorId = (int) ($_GET['actor'] ?? 0);
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$rows = Audit::recent($perPage, $offset, $action !== '' ? $action : null, $actorId > 0 ? $actorId : null);
$total = Audit::count($action !== '' ? $action : null, $actorId > 0 ? $actorId : null);
layout_start('Audit Log', $user);
?>
<h2>Audit Log</h2>
<form method="get" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap">
  <input name="action" placeholder="action" value="<?php echo H::e($action); ?>">
  <input name="actor" type="number" placeholder="actor id" value="<?php echo $actorId > 0 ? (int) $actorId : ''; ?>">
  <button type="submit">فیلتر</button>
</form>
<table class="table">
<tr><th>#</th><th>زمان</th><th>کنش</th><th>کاربر</th><th>نقش</th><th>هدف</th><th>نتیجه</th><th>دلیل</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo date('Y-m-d H:i', (int) $r['created_at']); ?></td>
<td><?php echo H::e((string) $r['action']); ?></td>
<td><?php echo (int) ($r['actor_id'] ?? 0); ?></td>
<td><?php echo H::e((string) ($r['actor_role'] ?? '')); ?></td>
<td><?php echo H::e((string) ($r['target_type'] ?? '')) . ':' . H::e((string) ($r['target_id'] ?? '')); ?></td>
<td><?php echo H::e((string) $r['result']); ?></td>
<td><?php echo H::e((string) ($r['reason'] ?? '')); ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php
$totalPages = (int) ceil($total / $perPage);
if ($totalPages > 1):
?>
<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
<?php for ($i = 1; $i <= $totalPages; $i++): ?>
<a class="btn <?php echo $i === $page ? '' : 'btn-secondary'; ?>" href="?page=<?php echo $i; ?>&action=<?php echo urlencode($action); ?>&actor=<?php echo $actorId; ?>"><?php echo $i; ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
