<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!H::csrfCheck($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    $rid = (int) ($_POST['rid'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $allowed = ['reviewing', 'resolved', 'rejected', 'escalated'];
    if ($rid > 0 && in_array($action, $allowed, true)) {
        Db::run("UPDATE {p}reports SET status = ?, handled = ? WHERE id = ?",
            [$action, in_array($action, ['resolved', 'rejected'], true) ? 1 : 0, $rid]);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason !== '') {
            Db::run("UPDATE {p}reports SET decision_reason = ? WHERE id = ?", [mb_substr($reason, 0, 255), $rid]);
        }
        Audit::log((int) $user['id'], 'report_' . $action, 'report', $rid, 'success', $reason);
    }
    H::redirect(H::base() . '/web/panel/reports.php');
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($statusFilter !== '') {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) Db::value("SELECT COUNT(*) FROM {p}reports $whereSql", $params);
$rows = Db::all("SELECT * FROM {p}reports $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset", $params);

layout_start('گزارش‌ها', $user);
?>
<h2>گزارش‌ها</h2>
<form method="get" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap">
  <select name="status">
    <option value="">همه</option>
    <?php foreach (['pending','reviewing','resolved','rejected','escalated'] as $s): ?>
    <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit">فیلتر</button>
</form>
<table class="table">
<tr><th>#</th><th>گزارش‌دهنده</th><th>پیام</th><th>دلیل</th><th>وضعیت</th><th>عمل</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo (int) $r['reporter_id']; ?></td>
<td><?php echo (int) $r['message_id']; ?></td>
<td><?php echo H::e((string) $r['reason']); ?></td>
<td><?php echo H::e((string) ($r['status'] ?? 'pending')); ?></td>
<td>
<?php if (($r['status'] ?? 'pending') !== 'resolved' && ($r['status'] ?? 'pending') !== 'rejected'): ?>
<form method="post" style="display:inline">
  <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
  <input type="hidden" name="rid" value="<?php echo (int) $r['id']; ?>">
  <select name="action">
    <option value="reviewing">در حال بررسی</option>
    <option value="resolved">حل شد</option>
    <option value="rejected">رد</option>
    <option value="escalated">ارجاع</option>
  </select>
  <input name="reason" placeholder="دلیل" style="width:80px">
  <button type="submit">ثبت</button>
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
<a class="btn <?php echo $i === $page ? '' : 'btn-secondary'; ?>" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>"><?php echo $i; ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
