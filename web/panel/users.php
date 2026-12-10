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
            H::log((int) $user['id'], 'admin_set_level', ['target' => $targetId, 'level' => $level]);
        } elseif ($action === 'award_plaque') {
            $name = trim((string) ($_POST['plaque_name'] ?? ''));
            if ($name !== '') {
                Db::insert("INSERT INTO {p}plaques (user_id, name, earned_at) VALUES (?, ?, ?)", [$targetId, mb_substr($name, 0, 64), time()]);
                H::log((int) $user['id'], 'admin_award_plaque', ['target' => $targetId, 'name' => $name]);
            }
        }
    }
    H::redirect(H::base() . '/web/panel/users.php?ok=1');
}

$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$total = (int) Db::value("SELECT COUNT(*) FROM {p}users");
$rows = Db::all("SELECT u.id, u.uid, u.username, u.display_name, u.is_banned, u.user_level, u.created_at, COUNT(p.id) AS plaque_count FROM {p}users u LEFT JOIN {p}plaques p ON p.user_id = u.id GROUP BY u.id ORDER BY u.id DESC LIMIT $perPage OFFSET $offset");
layout_start('کاربران', $user);
?>
<h2>کاربران</h2>
<?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">ذخیره شد.</div><?php endif; ?>
<table class="table">
<tr><th>آیدی</th><th>UID</th><th>نام</th><th>یوزرنیم</th><th>سطح</th><th>پلاک‌ها</th><th>وضعیت</th><th>تاریخ</th><th>عملیات</th></tr>
<?php foreach ($rows as $r): ?>
<?php $pc = (int) ($r['plaque_count'] ?? 0); ?>
<tr>
<td><?php echo (int) $r['id']; ?></td>
<td><code><?php echo H::e($r['uid']); ?></code></td>
<td><?php echo H::e((string) ($r['display_name'] ?? '')); ?></td>
<td><?php echo H::e((string) ($r['username'] ?? '')); ?></td>
<td><?php echo ((string) ($r['user_level'] ?? 'normal') === 'vip') ? 'VIP' : 'معمولی'; ?></td>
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
<a class="btn <?php echo $i === $page ? '' : 'btn-secondary'; ?>" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
