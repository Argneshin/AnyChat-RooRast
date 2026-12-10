<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
if (!H::hasPermission((int) $user['id'], 'broadcast.create')) {
    http_response_code(403);
    exit('دسترسی ندارید.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!H::csrfCheck($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    $cid = (int) ($_POST['campaign_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if ($cid > 0) {
        if ($action === 'pause') {
            Broadcast::pause($cid);
            Audit::log((int) $user['id'], 'broadcast_pause', 'campaign', $cid);
        } elseif ($action === 'resume') {
            Broadcast::resume($cid);
            Audit::log((int) $user['id'], 'broadcast_resume', 'campaign', $cid);
        } elseif ($action === 'cancel') {
            Broadcast::cancel($cid);
            Audit::log((int) $user['id'], 'broadcast_cancel', 'campaign', $cid);
        }
    }
    H::redirect(H::base() . '/web/panel/broadcasts.php');
}

$rows = Broadcast::listCampaigns(50);
layout_start('Broadcast', $user);
?>
<h2>کمپین‌های Broadcast</h2>
<table class="table">
<tr><th>#</th><th>عنوان</th><th>وضعیت</th><th>گیرندگان</th><th>ارسال‌شده</th><th>ناموفق</th><th>ایجاد</th><th>عمل</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><?php echo H::e((string) ($r['title'] ?? '')); ?></td>
<td><?php echo H::e((string) $r['status']); ?></td>
<td><?php echo (int) $r['total_recipients']; ?></td>
<td><?php echo (int) $r['sent_count']; ?></td>
<td><?php echo (int) $r['failed_count']; ?></td>
<td><?php echo date('Y-m-d H:i', (int) $r['created_at']); ?></td>
<td>
<?php if (in_array($r['status'], ['pending', 'running'], true)): ?>
<form method="post" style="display:inline">
  <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
  <input type="hidden" name="campaign_id" value="<?php echo (int) $r['id']; ?>">
  <button type="submit" name="action" value="pause">توقف</button>
</form>
<?php endif; ?>
<?php if ($r['status'] === 'paused'): ?>
<form method="post" style="display:inline">
  <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
  <input type="hidden" name="campaign_id" value="<?php echo (int) $r['id']; ?>">
  <button type="submit" name="action" value="resume">ادامه</button>
</form>
<?php endif; ?>
<?php if (!in_array($r['status'], ['completed', 'cancelled'], true)): ?>
<form method="post" style="display:inline">
  <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
  <input type="hidden" name="campaign_id" value="<?php echo (int) $r['id']; ?>">
  <button type="submit" name="action" value="cancel">لغو</button>
</form>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php layout_end(); ?>
