<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!H::csrfCheck($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    $mid = (int) ($_POST['msg_id'] ?? 0);
    if ($mid > 0 && H::hasPermission((int) $user['id'], 'messages.delete')) {
        Db::run("DELETE FROM {p}messages WHERE id = ?", [$mid]);
        Audit::log((int) $user['id'], 'message_delete', 'message', $mid, 'success');
    }
    H::redirect(H::base() . '/web/panel/messages.php?ok=1');
}

$search = trim((string) ($_GET['q'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(m.body LIKE ? OR CAST(m.from_id AS CHAR) LIKE ? OR CAST(m.to_id AS CHAR) LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) Db::value("SELECT COUNT(*) FROM {p}messages m $whereSql", $params);
$rows = Db::all(
    "SELECT m.id, m.from_id, m.to_id, m.body, m.seen, m.created_at, u.display_name
     FROM {p}messages m LEFT JOIN {p}users u ON u.id = m.from_id
     $whereSql ORDER BY m.id DESC LIMIT $perPage OFFSET $offset",
    $params
);

layout_start('پیام‌ها', $user);
?>
<h2>پیام‌ها</h2>
<form method="get" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap">
  <input name="q" placeholder="جستجو در متن/id" value="<?php echo H::e($search); ?>">
  <button type="submit">جستجو</button>
</form>
<table class="table">
<tr><th>#</th><th>از</th><th>به</th><th>متن</th><th>دیده</th><th>تاریخ</th><th>عمل</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo H::e((string) ($r['display_name'] ?? $r['from_id'])); ?></td>
<td><?php echo (int) $r['to_id']; ?></td>
<td><?php echo H::e(mb_substr((string) $r['body'], 0, 60)); ?></td>
<td><?php echo (int) $r['seen'] === 1 ? '✅' : '—'; ?></td>
<td><?php echo date('Y-m-d H:i', (int) $r['created_at']); ?></td>
<td>
<?php if (H::hasPermission((int) $user['id'], 'messages.delete')): ?>
<form method="post" style="display:inline">
  <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
  <input type="hidden" name="msg_id" value="<?php echo (int) $r['id']; ?>">
  <button type="submit" onclick="return confirm('حذف شود؟')">🗑</button>
</form>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php
$totalPages = (int) ceil($total / $perPage);
if ($totalPages > 1):
?>
<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
<?php for ($i = 1; $i <= $totalPages; $i++): ?>
<a class="btn <?php echo $i === $page ? '' : 'btn-secondary'; ?>" href="?page=<?php echo $i; ?>&q=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
