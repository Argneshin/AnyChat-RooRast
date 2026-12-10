<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
if (!H::hasPermission((int) $user['id'], 'settings.edit')) {
    http_response_code(403);
    exit('دسترسی ندارید.');
}
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!H::csrfCheck($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    $targetId = (int) ($_POST['user_id'] ?? 0);
    $roleSlug = trim((string) ($_POST['role_slug'] ?? ''));
    $op = (string) ($_POST['role_op'] ?? 'assign');
    if ($targetId > 0 && $roleSlug !== '') {
        // Protect super_admin
        if ($roleSlug === 'super_admin' && !Rbac::isSuperAdmin((int) $user['id'])) {
            $err = 'not_super_admin';
            Audit::log((int) $user['id'], 'role_assign', 'user', $targetId, 'denied', 'not_super_admin', ['role' => $roleSlug, 'op' => $op]);
        } elseif ($targetId === (int) $user['id'] && $roleSlug === 'super_admin' && $op === 'assign') {
            $err = 'self_escalation';
            Audit::log((int) $user['id'], 'role_assign', 'user', $targetId, 'denied', 'self_escalation', ['role' => $roleSlug]);
        } elseif ($roleSlug === 'super_admin' && $op === 'revoke' && Rbac::superAdminCount() <= 1) {
            $err = 'last_super_admin';
            Audit::log((int) $user['id'], 'role_assign', 'user', $targetId, 'denied', 'last_super_admin', ['role' => $roleSlug]);
        } else {
            if ($op === 'revoke') {
                $ok = Rbac::revokeRole($targetId, $roleSlug);
                Audit::log((int) $user['id'], 'user_revoke_role', 'user', $targetId, $ok ? 'success' : 'fail', '', ['role' => $roleSlug]);
            } else {
                $ok = Rbac::assignRole($targetId, $roleSlug, (int) $user['id']);
                Audit::log((int) $user['id'], 'user_assign_role', 'user', $targetId, $ok ? 'success' : 'fail', '', ['role' => $roleSlug]);
            }
            if (!$ok) {
                $err = 'fail';
            }
        }
    }
    if ($err === '') {
        H::redirect(H::base() . '/web/panel/roles.php?ok=1');
    }
}
layout_start('نقش‌ها و مجوزها', $user);
?>
<h2>تخصیص نقش به کاربر</h2>
<?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">ذخیره شد.</div><?php endif; ?>
<?php if ($err !== ''): ?><div class="alert alert-err">خطا: <?php echo H::e($err); ?></div><?php endif; ?>
<form method="post" style="margin-bottom:24px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
  <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
  <input name="user_id" placeholder="آیدی عددی کاربر" style="width:140px">
  <select name="role_slug">
    <?php foreach (Rbac::allRoles() as $r): ?>
    <option value="<?php echo H::e($r['slug']); ?>"><?php echo H::e($r['slug']); ?> — <?php echo H::e($r['name']); ?></option>
    <?php endforeach; ?>
  </select>
  <select name="role_op">
    <option value="assign">اعطا</option>
    <option value="revoke">لغو</option>
  </select>
  <button type="submit">اعمال</button>
</form>

<h2>نقش‌ها</h2>
<table class="table">
<tr><th>شناسه</th><th>Slug</th><th>نام</th><th>سیستمی</th><th>مجوزها</th><th>کاربران</th></tr>
<?php foreach (Rbac::allRoles() as $r): ?>
<?php
  $rc = (int) Db::value("SELECT COUNT(*) FROM {p}user_roles WHERE role_id = ?", [(int) $r['id']]);
?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><code><?php echo H::e($r['slug']); ?></code></td>
<td><?php echo H::e($r['name']); ?></td>
<td><?php echo (int) $r['is_system'] === 1 ? '✅' : '—'; ?></td>
<td><?php echo count(Rbac::rolePermissions((int) $r['id'])); ?></td>
<td><?php echo $rc; ?></td>
</tr>
<?php endforeach; ?>
</table>
<h2 style="margin-top:24px">مجوزها</h2>
<table class="table">
<tr><th>Slug</th><th>نام</th></tr>
<?php foreach (Rbac::allPermissions() as $p): ?>
<tr>
<td><code><?php echo H::e($p['slug']); ?></code></td>
<td><?php echo H::e($p['name']); ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php layout_end(); ?>
