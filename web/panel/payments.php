<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
if (!H::hasPermission((int) $user['id'], 'payments.view')) {
    http_response_code(403);
    exit('دسترسی ندارید.');
}
$search = trim((string) ($_GET['q'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$where = [];
$params = [];
if ($search !== '') {
    if (preg_match('/^\d+$/', $search)) {
        $where[] = 'user_id = ?';
        $params[] = (int) $search;
    } else {
        $where[] = 'charge_id LIKE ?';
        $params[] = '%' . $search . '%';
    }
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int) Db::value("SELECT COUNT(*) FROM {p}star_payments $whereSql", $params);
$rows = Db::all("SELECT * FROM {p}star_payments $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset", $params);
layout_start('پرداخت‌ها', $user);
?>
<h2>تراکنش‌های Stars</h2>
<form method="get" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap">
  <input name="q" placeholder="user_id یا charge_id" value="<?php echo H::e($search); ?>">
  <button type="submit">جستجو</button>
</form>
<table class="table">
<tr><th>#</th><th>کاربر</th><th>Charge ID</th><th>مبلغ</th><th>روزها</th><th>تاریخ</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo (int) $r['user_id']; ?></td>
<td><code><?php echo H::e((string) $r['charge_id']); ?></code></td>
<td><?php echo (int) $r['amount']; ?></td>
<td><?php echo (int) $r['days']; ?></td>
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
<a class="btn <?php echo $i === $page ? '' : 'btn-secondary'; ?>" href="?page=<?php echo $i; ?>&q=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
