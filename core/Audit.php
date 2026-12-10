<?php
/* RastChat v2 | راست‌چت - Audit Log */
final class Audit
{
    public static function log(
        ?int $actorId,
        string $action,
        string $targetType = '',
        $targetId = null,
        string $result = 'success',
        string $reason = '',
        array $meta = [],
        ?string $actorRole = null
    ): void {
        try {
            if ($actorRole === null && $actorId !== null) {
                $roles = Rbac::roles($actorId);
                $actorRole = $roles ? implode(',', $roles) : (H::isAdmin($actorId) ? 'super_admin' : null);
            }
            $ip = H::clientIp();
            $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            // Scrub sensitive keys from meta
            $scrubbed = self::scrub($meta);
            Db::run(
                "INSERT INTO {p}audit_logs (actor_id, actor_role, action, target_type, target_id, reason, result, meta, ip, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $actorId,
                    $actorRole,
                    $action,
                    $targetType !== '' ? $targetType : null,
                    $targetId !== null ? (string) $targetId : null,
                    $reason !== '' ? mb_substr($reason, 0, 255) : null,
                    $result,
                    $scrubbed ? json_encode($scrubbed, JSON_UNESCAPED_UNICODE) : null,
                    $ip !== '' ? $ip : null,
                    $ua !== '' ? $ua : null,
                    time(),
                ]
            );
        } catch (Throwable $e) {
            error_log('audit log failed: ' . $e->getMessage());
        }
    }

    private static function scrub(array $meta): array
    {
        $sensitive = ['password', 'pass', 'token', 'secret', 'session', 'csrf', 'hash'];
        $out = [];
        foreach ($meta as $k => $v) {
            $lower = strtolower((string) $k);
            $isSensitive = false;
            foreach ($sensitive as $s) {
                if (strpos($lower, $s) !== false) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                $out[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $out[$k] = self::scrub($v);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    public static function recent(int $limit = 50, int $offset = 0, ?string $action = null, ?int $actorId = null): array
    {
        $where = [];
        $params = [];
        if ($action !== null && $action !== '') {
            $where[] = 'action = ?';
            $params[] = $action;
        }
        if ($actorId !== null) {
            $where[] = 'actor_id = ?';
            $params[] = $actorId;
        }
        $sql = "SELECT * FROM {p}audit_logs";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY id DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        return Db::all($sql, $params);
    }

    public static function count(?string $action = null, ?int $actorId = null): int
    {
        $where = [];
        $params = [];
        if ($action !== null && $action !== '') {
            $where[] = 'action = ?';
            $params[] = $action;
        }
        if ($actorId !== null) {
            $where[] = 'actor_id = ?';
            $params[] = $actorId;
        }
        $sql = "SELECT COUNT(*) FROM {p}audit_logs";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        return (int) Db::value($sql, $params);
    }
}
