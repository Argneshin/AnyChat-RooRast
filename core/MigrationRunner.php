<?php
/* RastChat v2 | راست‌چت - Migration Runner */
final class MigrationRunner
{
    /** Registry of migrations: version => [name, up callable, down callable] */
    private static array $registry = [];

    public static function register(string $version, string $name, callable $up, ?callable $down = null): void
    {
        self::$registry[$version] = ['name' => $name, 'up' => $up, 'down' => $down];
    }

    /** Ensure migrations table exists */
    public static function ensureTable(): void
    {
        Db::pdo()->exec(Db::sql("CREATE TABLE IF NOT EXISTS {p}migrations (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            version VARCHAR(32) NOT NULL,
            name VARCHAR(128) NOT NULL,
            checksum CHAR(64) NULL,
            applied_at BIGINT NOT NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'applied',
            UNIQUE KEY version_uq (version)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"));
    }

    public static function applied(): array
    {
        self::ensureTable();
        $rows = Db::all("SELECT version, status FROM {p}migrations");
        $out = [];
        foreach ($rows as $r) {
            $out[$r['version']] = $r['status'];
        }
        return $out;
    }

    public static function pending(): array
    {
        $applied = self::applied();
        $pending = [];
        ksort(self::$registry);
        foreach (self::$registry as $ver => $mig) {
            if (!isset($applied[$ver]) || $applied[$ver] !== 'applied') {
                $pending[$ver] = $mig;
            }
        }
        return $pending;
    }

    public static function runPending(): array
    {
        self::ensureTable();
        $done = [];
        foreach (self::pending() as $ver => $mig) {
            $checksum = hash('sha256', $ver . $mig['name']);
            try {
                ($mig['up'])();
                Db::run(
                    "INSERT INTO {p}migrations (version, name, checksum, applied_at, status) VALUES (?, ?, ?, ?, 'applied')
                     ON DUPLICATE KEY UPDATE status = 'applied', applied_at = VALUES(applied_at)",
                    [$ver, $mig['name'], $checksum, time()]
                );
                $done[] = $ver;
            } catch (Throwable $e) {
                Db::run(
                    "INSERT INTO {p}migrations (version, name, checksum, applied_at, status) VALUES (?, ?, ?, ?, 'failed')
                     ON DUPLICATE KEY UPDATE status = 'failed'",
                    [$ver, $mig['name'], $checksum, time()]
                );
                throw $e;
            }
        }
        return $done;
    }

    public static function rollback(string $version): bool
    {
        $mig = self::$registry[$version] ?? null;
        if (!$mig || $mig['down'] === null) {
            return false;
        }
        try {
            ($mig['down'])();
            Db::run("UPDATE {p}migrations SET status = 'rolled_back' WHERE version = ?", [$version]);
            return true;
        } catch (Throwable $e) {
            error_log('rollback failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function status(): array
    {
        self::ensureTable();
        return Db::all("SELECT * FROM {p}migrations ORDER BY version ASC");
    }
}
