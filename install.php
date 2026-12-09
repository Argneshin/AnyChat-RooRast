<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

require_once __DIR__ . '/core/bootstrap.php';

if (rastchat_installed()) {
    http_response_code(403);
    echo 'نصب قبلاً انجام شده است. برای نصب مجدد فایل config.local.php را حذف کنید.';
    exit;
}

$step = (string) ($_GET['step'] ?? 'welcome');
$errors = [];
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save') {
        $token    = trim((string) ($_POST['token'] ?? ''));
        $username = trim((string) ($_POST['bot_username'] ?? ''));
        $host     = trim((string) ($_POST['db_host'] ?? 'localhost'));
        $port     = (int) ($_POST['db_port'] ?? 3306);
        $name     = trim((string) ($_POST['db_name'] ?? ''));
        $user     = trim((string) ($_POST['db_user'] ?? ''));
        $pass     = (string) ($_POST['db_pass'] ?? '');
        $prefix   = trim((string) ($_POST['db_prefix'] ?? 'rc_'));
        $adminId  = (int) ($_POST['admin_id'] ?? 0);
        $webBase  = trim((string) ($_POST['web_base'] ?? ''));
        $secret   = bin2hex(random_bytes(16));

        // تست DB
        try {
            $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (Throwable $e) {
            $errors[] = 'اتصال به دیتابیس ناموفق: ' . $e->getMessage();
        }

        // تست توکن
        if ($token !== '') {
            $ch = curl_init('https://api.telegram.org/bot' . $token . '/getMe');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $r = json_decode((string) curl_exec($ch), true);
            curl_close($ch);
            if (empty($r['ok'])) {
                $errors[] = 'توکن ربات نامعتبر است.';
            } elseif ($username === '') {
                $username = (string) ($r['result']['username'] ?? '');
            }
        }

        if (!$errors) {
            // نوشتن config.local.php
            $local = [
                'bot' => ['token' => $token, 'username' => $username],
                'db'  => ['host' => $host, 'port' => $port, 'name' => $name, 'user' => $user, 'pass' => $pass, 'prefix' => $prefix],
                'web' => ['base' => $webBase],
                'admin' => ['ids' => $adminId > 0 ? [$adminId] : []],
            ];
            $code = "<?php\nreturn " . var_export($local, true) . ";\n";
            file_put_contents(__DIR__ . '/config.local.php', $code);

            // راه‌اندازی مجدد
            require_once __DIR__ . '/core/bootstrap.php';
            if (!rastchat_installed()) {
                Schema::install();
                Schema::defaults();
                if (Schema::hasV1()) {
                    Schema::migrateV1();
                }
            }
            // webhook secret
            H::setSetting('webhook_secret', $secret);

            // setWebhook
            $webhookUrl = rtrim($webBase, '/') . '/bot.php';
            Telegram::boot($token);
            $wh = Telegram::call('setWebhook', [
                'url' => $webhookUrl,
                'secret_token' => $secret,
                'allowed_updates' => json_encode(['message', 'callback_query', 'pre_checkout_query']),
            ]);
            if (empty($wh['ok'])) {
                $errors[] = 'تنظیم وبهوک ناموفق: ' . ($wh['description'] ?? '');
            } else {
                $ok = 'نصب کامل شد. وبهوک تنظیم شد.';
                $step = 'done';
                // تنظیم کرون به صورت خودکار (best-effort)
                try {
                    $cronPath = __DIR__ . '/cron.php';
                    $cronCmd  = '* * * * * /usr/bin/php ' . $cronPath . ' >/dev/null 2>&1';
                    $existing = (string) @shell_exec('crontab -l 2>/dev/null');
                    if (strpos($existing, 'cron.php') === false) {
                        $tmp = tempnam(sys_get_temp_dir(), 'rc_');
                        if ($tmp) {
                            file_put_contents($tmp, ($existing !== '' ? rtrim($existing) . "\n" : '') . $cronCmd . "\n");
                            @shell_exec('crontab ' . escapeshellarg($tmp) . ' 2>&1');
                            @unlink($tmp);
                        }
                    }
                } catch (Throwable $e) {
                    // ignore: poor-man's cron in bot.php covers it
                }
                // حذف خودکار نصب‌کننده
                $selfDeleted = @unlink(__FILE__);
                if (!$selfDeleted) {
                    $ok .= ' لطفاً فایل install.php را دستی حذف کن.';
                } else {
                    $ok .= ' فایل install.php حذف شد.';
                }
            }
        }
    }
}

// آدرس پیش‌فرض
$defaultBase = H::base();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<title>RastChat v2 — نصب</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root{
--pearl:#FFFDF9;--warm:#F7F1E9;--orange:#F58220;--deep:#D95B16;--apricot:#FFB66D;
--ink:#292723;--charcoal:#45413C;--gray:#8F8981;--border:#E9E1D8;--surface:#F5F1EC;
--success:#27845D;--error:#C9473D;
}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:var(--pearl);color:var(--ink)}
.wrap{max-width:720px;margin:40px auto;padding:24px}
.card{background:#fff;border:1px solid var(--border);border-radius:16px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,.05)}
h1{color:var(--orange);margin:0 0 8px}
label{display:block;margin:12px 0 4px;font-weight:600}
input{width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:10px;font-size:14px}
button{background:var(--orange);color:#fff;border:0;padding:12px 20px;border-radius:10px;font-size:15px;cursor:pointer;margin-top:16px}
button:hover{background:var(--deep)}
.err{background:#FDECEA;color:var(--error);padding:10px;border-radius:10px;margin:12px 0}
.ok{background:#E6F4ED;color:var(--success);padding:10px;border-radius:10px;margin:12px 0}
small{color:var(--gray)}
.footer{text-align:center;margin-top:24px;color:var(--gray);font-size:12px}
</style>
</head>
<body>
<div class="wrap">
<div class="card">
<h1>RastChat v2 — نصب</h1>
<p>پنل نصب خودکار. تمام فیلدها را پر کن و «نصب» را بزن.</p>
<?php foreach ($errors as $e): ?>
<div class="err"><?php echo H::e($e); ?></div>
<?php endforeach; ?>
<?php if ($ok !== ''): ?>
<div class="ok"><?php echo H::e($ok); ?></div>
<p>آدرس وبهوک: <code><?php echo H::e(rtrim($webBase, '/') . '/bot.php'); ?></code></p>
<p>secret_token ذخیره شد. حذف install.php را فراموش نکن.</p>
<?php else: ?>
<form method="post">
<input type="hidden" name="action" value="save">
<label>توکن ربات</label>
<input name="token" required>
<label>یوزرنیم ربات (بدون @)</label>
<input name="bot_username" placeholder="RastChatBot">
<label>آیدی عددی ادمین</label>
<input name="admin_id" type="number">
<label>آدرس پایه (base URL)</label>
<input name="web_base" value="<?php echo H::e($defaultBase); ?>" required>
<label>هاست دیتابیس</label>
<input name="db_host" value="localhost">
<label>پورت</label>
<input name="db_port" value="3306" type="number">
<label>نام دیتابیس</label>
<input name="db_name" required>
<label>کاربر دیتابیس</label>
<input name="db_user" required>
<label>رمز دیتابیس</label>
<input name="db_pass" type="password">
<label>پیشوند جدول‌ها</label>
<input name="db_prefix" value="rc_">
<button type="submit">نصب</button>
</form>
<?php endif; ?>
</div>
<div class="footer"><?php echo H::e(H::brand('footer')); ?></div>
</div>
</body>
</html>
