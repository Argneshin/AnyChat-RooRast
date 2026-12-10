<?php
/* RastChat v2 | راست‌چت - RBAC */
final class Rbac
{
    /** Cached role slugs per user */
    private static array $roleCache = [];
    private static array $permCache = [];

    public static function roles(int $userId): array
    {
        if (isset(self::$roleCache[$userId])) {
            return self::$roleCache[$userId];
        }
        try {
            $rows = Db::all(
                "SELECT r.slug FROM {p}user_roles ur JOIN {p}roles r ON r.id = ur.role_id WHERE ur.user_id = ?",
                [$userId]
            );
            $slugs = array_column($rows, 'slug');
            self::$roleCache[$userId] = $slugs;
            return $slugs;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function permissions(int $userId): array
    {
        if (isset(self::$permCache[$userId])) {
            return self::$permCache[$userId];
        }
        try {
            $rows = Db::all(
                "SELECT DISTINCT rp.permission_slug
                 FROM {p}user_roles ur
                 JOIN {p}role_permissions rp ON rp.role_id = ur.role_id
                 WHERE ur.user_id = ?",
                [$userId]
            );
            $perms = array_column($rows, 'permission_slug');
            self::$permCache[$userId] = $perms;
            return $perms;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function has(int $userId, string $permission): bool
    {
        // Super admins via config always have everything
        if (H::isAdmin($userId)) {
            return true;
        }
        return in_array($permission, self::permissions($userId), true);
    }

    public static function hasRole(int $userId, string $roleSlug): bool
    {
        return in_array($roleSlug, self::roles($userId), true);
    }

    public static function isSuperAdmin(int $userId): bool
    {
        $ids = array_map('intval', (array) (H::$cfg['admin']['ids'] ?? []));
        if (in_array($userId, $ids, true)) {
            return true;
        }
        return self::hasRole($userId, 'super_admin');
    }

    public static function assignRole(int $userId, string $roleSlug, ?int $assignedBy = null): bool
    {
        $role = Db::one("SELECT id FROM {p}roles WHERE slug = ? LIMIT 1", [$roleSlug]);
        if (!$role) {
            return false;
        }
        Db::run(
            "INSERT IGNORE INTO {p}user_roles (user_id, role_id, assigned_by, assigned_at) VALUES (?, ?, ?, ?)",
            [$userId, (int) $role['id'], $assignedBy, time()]
        );
        self::clearCache($userId);
        return true;
    }

    public static function revokeRole(int $userId, string $roleSlug): bool
    {
        $role = Db::one("SELECT id FROM {p}roles WHERE slug = ? LIMIT 1", [$roleSlug]);
        if (!$role) {
            return false;
        }
        Db::run("DELETE FROM {p}user_roles WHERE user_id = ? AND role_id = ?", [$userId, (int) $role['id']]);
        self::clearCache($userId);
        return true;
    }

    public static function clearCache(int $userId): void
    {
        unset(self::$roleCache[$userId], self::$permCache[$userId]);
    }

    public static function allRoles(): array
    {
        return Db::all("SELECT * FROM {p}roles ORDER BY id ASC");
    }

    public static function allPermissions(): array
    {
        return Db::all("SELECT * FROM {p}permissions ORDER BY slug ASC");
    }

    public static function rolePermissions(int $roleId): array
    {
        $rows = Db::all("SELECT permission_slug FROM {p}role_permissions WHERE role_id = ?", [$roleId]);
        return array_column($rows, 'permission_slug');
    }

    public static function setRolePermissions(int $roleId, array $perms): void
    {
        Db::run("DELETE FROM {p}role_permissions WHERE role_id = ?", [$roleId]);
        foreach ($perms as $p) {
            Db::run(
                "INSERT IGNORE INTO {p}role_permissions (role_id, permission_slug, created_at) VALUES (?, ?, ?)",
                [$roleId, $p, time()]
            );
        }
    }

    /** Count super admins (for last-super-admin protection) */
    public static function superAdminCount(): int
    {
        $role = Db::one("SELECT id FROM {p}roles WHERE slug = 'super_admin' LIMIT 1");
        if (!$role) {
            return 0;
        }
        return (int) Db::value("SELECT COUNT(*) FROM {p}user_roles WHERE role_id = ?", [(int) $role['id']]);
    }
}
