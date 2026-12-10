<?php
require_once __DIR__ . '/../../core/bootstrap.php';
require_once __DIR__ . '/../partials/layout.php';

$botUsername = (string) (H::$cfg['bot']['username'] ?? '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['id'])) {
    // Telegram Login Widget returns query params
    $data = $_GET;
    if (isset($data['id'])) {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!H::rateLimit('panel_login:' . $ip, 10, 900)) {
            $errors[] = 'تلاش‌های ورود زیاد است. کمی بعد دوباره تلاش کنید.';
        } else {
            $check = $data;
            $hash = (string) ($check['hash'] ?? '');
            unset($check['hash']);
            $authDate = (int) ($check['auth_date'] ?? 0);
            if ($authDate <= 0 || $authDate < time() - 86400 || $authDate > time() + 60) {
                $errors[] = 'احراز هویت منقضی شده است.';
            } else {
                ksort($check);
                $parts = [];
                foreach ($check as $k => $v) {
                    $parts[] = $k . '=' . $v;
                }
                $dataCheck = implode("\n", $parts);
                $secretKey = hash('sha256', (string) H::$cfg['bot']['token'], true);
                $calc = hash_hmac('sha256', $dataCheck, $secretKey);
                if (!hash_equals($calc, $hash)) {
                    $errors[] = 'احراز هویت نامعتبر است.';
                    Audit::log(null, 'panel_login_failed', 'user', (int) ($data['id'] ?? 0), 'fail', 'invalid_hash');
                } else {
                    $userId = (int) $data['id'];
                    $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$userId]);
                    if (!$user || !H::isAdmin($userId)) {
                        $errors[] = 'شما ادمین نیستید.';
                        Audit::log($userId, 'panel_login_failed', 'user', $userId, 'fail', 'not_admin');
                    } else {
                        $sid = bin2hex(random_bytes(32));
                        Db::run("INSERT INTO {p}sessions (id, user_id, created_at, expires_at) VALUES (?, ?, ?, ?)", [$sid, $userId, time(), time() + 86400]);
                        rastchat_session_params();
                        if (session_status() !== PHP_SESSION_ACTIVE) {
                            session_start();
                        }
                        session_regenerate_id(true);
                        $_SESSION['rastchat_sid'] = $sid;
                        Audit::log($userId, 'panel_login', 'user', $userId, 'success');
                        H::redirect(H::base() . '/web/panel/index.php');
                    }
                }
            }
        }
    }
}

layout_start('ورود — RastChat');
?>
<h2>ورود به پنل مدیریت</h2>
<?php foreach ($errors as $e): ?>
<div class="alert alert-error"><?php echo H::e($e); ?></div>
<?php endforeach; ?>
<p>با حساب تلگرام خود وارد شوید:</p>
<script async src="https://telegram.org/js/telegram-widget.js?22"
        data-telegram-login="<?php echo H::e($botUsername); ?>"
        data-size="large"
        data-radius="10"
        data-auth-url="<?php echo H::e(H::base() . '/web/panel/login.php'); ?>"
        data-request-access="write"></script>
<?php layout_end(); ?>