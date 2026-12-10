<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * توابع مشترک: امنیت، اعتبارسنجی، لاگ، برند.
 */
final class H
{
    public static array $cfg = [];

    public static function boot(array $cfg): void
    {
        self::$cfg = $cfg;
        date_default_timezone_set('Asia/Tehran');
    }

    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function now(): int
    {
        return time();
    }

    public static function brand(string $key, string $fallback = ''): string
    {
        return (string) (self::$cfg['brand'][$key] ?? $fallback);
    }

    public static function footer(): string
    {
        return self::brand('footer');
    }

    public static function base(): string
    {
        $base = rtrim((string) (self::$cfg['web']['base'] ?? ''), '/');
        if ($base !== '') {
            return $base;
        }
        $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $scheme = $https ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $dir = preg_replace('#/(web|web/panel)$#', '', $dir);
        if ($dir === '' || $dir === '/') {
            $dir = '';
        }
        return $scheme . '://' . $host . $dir;
    }

    public static function isAdmin(int $userId): bool
    {
        $ids = array_map('intval', (array) (self::$cfg['admin']['ids'] ?? []));
        if (in_array($userId, $ids, true)) {
            return true;
        }
        try {
            return Rbac::hasRole($userId, 'super_admin') || Rbac::hasRole($userId, 'admin');
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function hasPermission(int $userId, string $permission): bool
    {
        if (H::isAdmin($userId)) {
            // Config admins have all permissions
            $ids = array_map('intval', (array) (self::$cfg['admin']['ids'] ?? []));
            if (in_array($userId, $ids, true)) {
                return true;
            }
        }
        try {
            return Rbac::has($userId, $permission);
        } catch (Throwable $e) {
            return false;
        }
    }

    /** شناسه ثابت ۸ کاراکتری */
    public static function uid8(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 8; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    public static function randomSlug(int $len = 8): string
    {
        $alphabet = 'abcdefghijkmnopqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    public static function reservedSlugs(): array
    {
        return [
            'admin', 'administrator', 'support', 'developer', 'devparsi', 'rastchat',
            'roorast', 'argneshin', 'help', 'start', 'panel', 'login', 'api', 'bot',
            'root', 'system', 'official', 'news', 'info', 'test', 'null', 'undefined',
        ];
    }

    /** نام کاربری داخلی: ۴ تا ۳۲ کاراکتر، حروف/عدد/underscore */
    public static function validUsername(string $name): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]{4,32}$/', $name)) {
            return false;
        }
        if (strpos($name, '__') !== false) {
            return false;
        }
        return !in_array(strtolower($name), self::reservedSlugs(), true);
    }

    public static function validSlug(string $slug): bool
    {
        $min = (int) (self::$cfg['limits']['slug_min'] ?? 4);
        $max = (int) (self::$cfg['limits']['slug_max'] ?? 32);
        if (strlen($slug) < $min || strlen($slug) > $max) {
            return false;
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $slug)) {
            return false;
        }
        return !in_array(strtolower($slug), self::reservedSlugs(), true);
    }

    public static function log(?int $actor, string $action, array $meta = [], string $ip = ''): void
    {
        try {
            Db::run(
                "INSERT INTO {p}logs (actor_id, action, meta, ip, created_at) VALUES (?, ?, ?, ?, ?)",
                [$actor, $action, json_encode($meta, JSON_UNESCAPED_UNICODE), $ip, self::now()]
            );
        } catch (Throwable $e) {
            error_log('log failed: ' . $e->getMessage());
        }
    }

    public static function setting(string $key, ?string $default = null): ?string
    {
        try {
            $v = Db::value("SELECT v FROM {p}settings WHERE k = ? LIMIT 1", [$key]);
            return $v === null ? $default : (string) $v;
        } catch (Throwable $e) {
            return $default;
        }
    }

    public static function setSetting(string $key, string $value): void
    {
        Db::run(
            "INSERT INTO {p}settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)",
            [$key, $value]
        );
    }

    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function csrfCheck(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::e(self::csrfToken()) . '">';
    }

    /** محدودیت نرخ اتمیک بر پایه دیتابیس (fallback: فایل) */
    public static function rateLimit(string $key, int $max, int $window): bool
    {
        if ($max <= 0 || $window <= 0) {
            return true;
        }
        $key = hash('sha256', $key);
        $now = time();
        $threshold = $now - $window;
        try {
            if (self::dbReady()) {
                Db::run(
                    "INSERT INTO {p}rate_limits (k, window_start, hits, updated_at) VALUES (?, ?, 1, ?)
                     ON DUPLICATE KEY UPDATE
                       hits = IF(window_start <= ?, 1, hits + 1),
                       window_start = IF(window_start <= ?, ?, window_start),
                       updated_at = ?",
                    [$key, $now, $now, $threshold, $threshold, $now, $now]
                );
                $row = Db::one("SELECT hits FROM {p}rate_limits WHERE k = ? LIMIT 1", [$key]);
                $hits = (int) ($row['hits'] ?? 1);
                return $hits <= $max;
            }
        } catch (Throwable $e) {
            error_log('rateLimit db failed: ' . $e->getMessage());
        }
        // fallback فایل‌بیس
        $dir = sys_get_temp_dir() . '/rastchat_rl';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $file = $dir . '/' . $key . '.json';
        $hits = [];
        if (is_file($file)) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (is_array($data)) {
                $hits = $data;
            }
        }
        $hits = array_values(array_filter($hits, fn($t) => is_int($t) && $t > $threshold));
        if (count($hits) >= $max) {
            return false;
        }
        $hits[] = $now;
        @file_put_contents($file, json_encode($hits), LOCK_EX);
        return true;
    }

    private static function dbReady(): bool
    {
        try {
            Db::pdo();
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $url): void
    {
        header('Location: ' . $url, true, 303);
        exit;
    }

    public static function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public static function fa(string $text): string
    {
        return $text;
    }

    /** بررسی عضویت کاربر در کانال (auto-verify) */
    public static function checkChannelMembership(int $userId, string $channel): bool
    {
        try {
            $res = Telegram::call('getChatMember', [
                'chat_id' => $channel,
                'user_id' => $userId,
            ]);
            if (!is_array($res) || !isset($res['result']['status'])) {
                return false;
            }
            $status = (string) $res['result']['status'];
            return in_array($status, ['member', 'administrator', 'creator', 'restricted'], true);
        } catch (Throwable $e) {
            return false;
        }
    }

    /** اجرای کارهای دوره‌ای (cron) */
    public static function runCron(): void
    {
        try {
            Db::run("UPDATE {p}users SET is_banned = 0, ban_until = NULL WHERE is_banned = 1 AND ban_until IS NOT NULL AND ban_until <= ?", [time()]);
            Db::run("DELETE FROM {p}spam WHERE created_at < ?", [time() - 86400]);
            Db::run("DELETE FROM {p}sessions WHERE expires_at < ?", [time()]);
            Db::run("DELETE FROM {p}webhook_updates WHERE created_at < ?", [time() - 86400]);
            Db::run("DELETE FROM {p}rate_limits WHERE window_start < ?", [time() - 86400]);
            // Process broadcast queue batch
            try {
                Broadcast::processBatch(20);
            } catch (Throwable $e) {
                error_log('broadcast batch failed: ' . $e->getMessage());
            }
            self::setSetting('last_cron_at', (string) time());
        } catch (Throwable $e) {
            error_log('cron failed: ' . $e->getMessage());
        }
    }

    /** اجرای cron در صورت گذشتن فاصله */
    public static function runCronIfDue(int $interval = 60): void
    {
        try {
            $last = (int) (self::setting('last_cron_at', '0') ?? '0');
            if (time() - $last >= $interval) {
                self::runCron();
            }
        } catch (Throwable $e) {
            // ignore
        }
    }
}
