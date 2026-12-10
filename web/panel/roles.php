<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();
if (!H::hasPermission((int) $user['id'], 'settings.edit')) {
    http_response_code(403);
    exit('دسترسی ندارید.');
}
layout_start('نقش‌ها و مجوزها', $user);
?>
<h2>نقش‌ها</h2>
<table class="table">
<tr><th>شناسه</th><th>Slug</th><th>نام</th><th>سیستمی</th><th>مجوزها</th></tr>
<?php foreach (Rbac::allRoles() as $r): ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><code><?php echo H::e($r['slug']); ?></code></td>
<td><?php echo H::e($r['name']); ?></td>
<td><?php echo (int) $r['is_system'] === 1 ? '✅' : '—'; ?></td>
<td><?php echo count(Rbac::rolePermissions((int) $r['id'])); ?></td>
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
