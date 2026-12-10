<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';
$user = panel_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!H::csrfCheck($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('CSRF invalid');
    }
    $targetId = (int) ($_POST['user_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if ($targetId > 0) {
        if ($action === 'set_level') {
            $level = (string) ($_POST['level'] ?? 'normal');
            if (!in_array($level, ['normal', 'vip'], true)) {
                $level = 'normal';
            }
            Db::run("UPDATE {p}users SET user_level = ? WHERE id = ?", [$level, $targetId]);
            Audit::log((int) $user['id'], 'user_set_level', 'user', $targetId, 'success', '', ['level' => $level]);
        } elseif ($action === 'award_plaque') {
            $name = trim((string) ($_POST['plaque_name'] ?? ''));
            if ($name !== '') {
                Db::insert("INSERT INTO {p}plaques (user_id, name, earned_at) VALUES (?, ?, ?)", [$targetId, mb_substr($name, 0, 64), time()]);
                Audit::log((int) $user['id'], 'user_award_plaque', 'user', $targetId, 'success', '', ['name' => $name]);
            }
        } elseif ($action === 'toggle_ban') {
            $u = Db::one("SELECT is_banned FROM {p}users WHERE id = ? LIMIT 1", [$targetId]);
            $new = ((int) ($u['is_banned'] ?? 0) === 1) ? 0 : 1;
            Db::run("UPDATE {p}users SET is_banned = ?, ban_until = NULL WHERE id = ?", [$new, $targetId]);
            Audit::log((int) $user['id'], 'user_toggle_ban', 'user', $targetId, 'success', '', ['banned' => $new]);
        } elseif ($action === 'set_role') {
            $roleSlug = trim((string) ($_POST['role_slug'] ?? ''));
            $op = (string) ($_POST['role_op'] ?? 'assign'); // assign | revoke
            // Permission check: users.edit required
            if (!H::hasPermission((int) $user['id'], 'users.edit')) {
                http_response_code(403);
                exit('دسترسی ندارید.');
            }
            // Protect super_admin: only super admins can assign/revoke it
            if ($roleSlug === 'super_admin' && !Rbac::isSuperAdmin((int) $user['id'])) {
                Audit::log((int) $user['id'], 'user_set_role', 'user', $targetId, 'denied', 'not_super_admin', ['role' => $roleSlug, 'op' => $op]);
                H::redirect(H::base() . '/web/panel/users.php?err=perm');
                return;
            }
            // Prevent self-escalation to super_admin
            if ($targetId === (int) $user['id'] && $roleSlug === 'super_admin' && $op === 'assign') {
                Audit::log((int) $user['id'], 'user_set_role', 'user', $targetId, 'denied', 'self_escalation', ['role' => $roleSlug]);
                H::redirect(H::base() . '/web/panel/users.php?err=self');
                return;
            }
            // Protect last super admin from revoke
            if ($roleSlug === 'super_admin' && $op === 'revoke' && Rbac::superAdminCount() <= 1) {
                Audit::log((int) $user['id'], 'user_set_role', 'user', $targetId, 'denied', 'last_super_admin', ['role' => $roleSlug]);
                H::redirect(H::base() . '/web/panel/users.php?err=lastsa');
                return;
            }
            if ($op === 'revoke') {
                $ok = Rbac::revokeRole($targetId, $roleSlug);
                Audit::log((int) $user['id'], 'user_revoke_role', 'user', $targetId, $ok ? 'success' : 'fail', '', ['role' => $roleSlug]);
            } else {
                $ok = Rbac::assignRole($targetId, $roleSlug, (int) $user['id']);
                Audit::log((int) $user['id'], 'user_assign_role', 'user', $targetId, $ok ? 'success' : 'fail', '', ['role' => $roleSlug]);
            }
        }
    }
    H::redirect(H::base() . '/web/panel/users.php?ok=1');
}

// Search/filter
$search = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$levelFilter = trim((string) ($_GET['level'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($search !== '') {
    if (preg_match('/^\d+$/', $search)) {
        $where[] = 'u.id = ?';
        $params[] = (int) $search;
    } else {
        $where[] = '(u.username LIKE ? OR u.display_name LIKE ? OR u.uid LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
}
if ($status === 'banned') {
    $where[] = 'u.is_banned = 1';
} elseif ($status === 'active') {
    $where[] = 'u.is_banned = 0';
}
if ($levelFilter === 'vip' || $levelFilter === 'normal') {
    $where[] = 'u.user_level = ?';
    $params[] = $levelFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) Db::value("SELECT COUNT(*) FROM {p}users u $whereSql", $params);
$rows = Db::all(
    "SELECT u.id, u.uid, u.username, u.display_name, u.is_banned, u.user_level, u.created_at, COUNT(p.id) AS plaque_count
     FROM {p}users u LEFT JOIN {p}plaques p ON p.user_id = u.id
     $whereSql GROUP BY u.id ORDER BY u.id DESC LIMIT $perPage OFFSET $offset",
    $params
);
// Fetch roles for displayed users
$userRolesMap = [];
$ids = array_column($rows, 'id');
if ($ids) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $rr = Db::all("SELECT ur.user_id, r.slug, r.name FROM {p}user_roles ur JOIN {p}roles r ON r.id = ur.role_id WHERE ur.user_id IN ($ph)", $ids);
    foreach ($rr as $r) {
        $userRolesMap[(int) $r['user_id']][] = $r;
    }
}
$allRoles = Rbac::allRoles();

layout_start('کاربران', $user);
?>
<h2>کاربران</h2>
<?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">ذخیره شد.</div><?php endif; ?>
<?php if (isset($_GET['err'])): ?><div class="alert alert-err">عملیات انجام نشد: <?php echo H::e((string) $_GET['err']); ?></div><?php endif; ?>
<form method="get" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap">
  <input name="q" placeholder="جستجو (id/username/uid)" value="<?php echo H::e($search); ?>">
  <select name="status">
    <option value="">همه وضعیت‌ها</option>
    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>فعال</option>
    <option value="banned" <?php echo $status === 'banned' ? 'selected' : ''; ?>>مسدود</option>
  </select>
  <select name="level">
    <option value="">همه سطوح</option>
    <option value="normal" <?php echo $levelFilter === 'normal' ? 'selected' : ''; ?>>معمولی</option>
    <option value="vip" <?php echo $levelFilter === 'vip' ? 'selected' : ''; ?>>VIP</option>
  </select>
  <button type="submit">فیلتر</button>
</form>
<table class="table">
<tr><th>آیدی</th><th>UID</th><th>نام</th><th>یوزرنیم</th><th>سطح</th><th>نقش‌ها</th><th>پلاک‌ها</th><th>وضعیت</th><th>تاریخ</th><th>عملیات</th></tr>
<?php foreach ($rows as $r): ?>
<?php $pc = (int) ($r['plaque_count'] ?? 0); ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><code><?php echo H::e($r['uid']); ?></code></td>
<td><?php echo H::e((string) ($r['display_name'] ?? '')); ?></td>
<td><?php echo H::e((string) ($r['username'] ?? '')); ?></td>
<td><?php echo ((string) ($r['user_level'] ?? 'normal') === 'vip') ? 'VIP' : 'معمولی'; ?></td>
<td><?php
  $urs = $userRolesMap[(int) $r['id']] ?? [];
  if ($urs) {
    foreach ($urs as $ur) {
      echo '<span class="badge" style="margin:1px">' . H::e($ur['slug']) . '</span> ';
    }
  } else {
    echo '—';
  }
?></td>
<td><?php echo $pc; ?></td>
<td><?php echo (int) $r['is_banned'] === 1 ? '⛔️' : '✅'; ?></td>
<td><?php echo date('Y-m-d', (int) $r['created_at']); ?></td>
<td>
  <form method="post" style="display:inline-block;margin:2px 0">
    <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
    <input type="hidden" name="user_id" value="<?php echo (int) $r['id']; ?>">
    <input type="hidden" name="action" value="set_level">
    <select name="level">
      <option value="normal" <?php echo (($r['user_level'] ?? 'normal') === 'normal') ? 'selected' : ''; ?>>معمولی</option>
      <option value="vip" <?php echo (($r['user_level'] ?? 'normal') === 'vip') ? 'selected' : ''; ?>>VIP</option>
    </select>
    <button type="submit">سطح</button>
  </form>
  <form method="post" style="display:inline-block;margin:2px 0">
    <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
    <input type="hidden" name="user_id" value="<?php echo (int) $r['id']; ?>">
    <input type="hidden" name="action" value="award_plaque">
    <input name="plaque_name" placeholder="نام پلاک" style="width:90px">
    <button type="submit">پلاک</button>
  </form>
  <form method="post" style="display:inline-block;margin:2px 0">
    <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
    <input type="hidden" name="user_id" value="<?php echo (int) $r['id']; ?>">
    <input type="hidden" name="action" value="toggle_ban">
    <button type="submit"><?php echo (int) $r['is_banned'] === 1 ? 'رفع بن' : 'بن'; ?></button>
  </form>
  <form method="post" style="display:inline-block;margin:2px 0">
    <input type="hidden" name="csrf" value="<?php echo H::e(H::csrfToken()); ?>">
    <input type="hidden" name="user_id" value="<?php echo (int) $r['id']; ?>">
    <input type="hidden" name="action" value="set_role">
    <select name="role_slug">
      <?php foreach ($allRoles as $rl): ?>
      <option value="<?php echo H::e($rl['slug']); ?>"><?php echo H::e($rl['slug']); ?></option>
      <?php endforeach; ?>
    </select>
    <select name="role_op">
      <option value="assign">اعطا</option>
      <option value="revoke">لغو</option>
    </select>
    <button type="submit">نقش</button>
  </form>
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
<a class="btn <?php echo $i === $page ? '' : 'btn-secondary'; ?>" href="?page=<?php echo $i; ?>&q=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&level=<?php echo urlencode($levelFilter); ?>"><?php echo $i; ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
