<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * ساخت جدول‌ها و مهاجرت از نسخه ۱.
 */
final class Schema
{
    public static function statements(): array
    {
        return [
            "CREATE TABLE IF NOT EXISTS {p}users (
                id BIGINT NOT NULL PRIMARY KEY,
                uid CHAR(8) NOT NULL,
                username VARCHAR(32) NULL,
                display_name VARCHAR(64) NULL,
                lang VARCHAR(5) NULL DEFAULT NULL,
                is_admin TINYINT NOT NULL DEFAULT 0,
                is_banned TINYINT NOT NULL DEFAULT 0,
                ban_until BIGINT NULL,
                stars_until BIGINT NULL,
                sleep_until BIGINT NULL,
                state VARCHAR(64) NULL,
                state_data TEXT NULL,
                username_changes INT NOT NULL DEFAULT 0,
                hide_name TINYINT NOT NULL DEFAULT 0,
                tagging_on TINYINT NOT NULL DEFAULT 0,
                whisper_enabled TINYINT NOT NULL DEFAULT 1,
                gender VARCHAR(10) NULL DEFAULT NULL,
                stranger_visible TINYINT NOT NULL DEFAULT 1,
                last_stranger_partner BIGINT NULL,
                user_level VARCHAR(16) NOT NULL DEFAULT 'normal',
                created_at BIGINT NOT NULL,
                updated_at BIGINT NOT NULL,
                last_seen_at BIGINT NULL,
                UNIQUE KEY uid_uq (uid),
                UNIQUE KEY username_uq (username)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}links (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT NOT NULL,
                slug VARCHAR(32) NOT NULL,
                title VARCHAR(64) NULL,
                welcome_on TINYINT NOT NULL DEFAULT 1,
                welcome_text TEXT NULL,
                delivery_mode VARCHAR(10) NOT NULL DEFAULT 'direct',
                seen_tick TINYINT NOT NULL DEFAULT 1,
                reactions TINYINT NOT NULL DEFAULT 1,
                safe_mode TINYINT NOT NULL DEFAULT 0,
                sleep_on TINYINT NOT NULL DEFAULT 0,
                sleep_from VARCHAR(5) NULL,
                sleep_to VARCHAR(5) NULL,
                sleep_text TEXT NULL,
                filter_on TINYINT NOT NULL DEFAULT 0,
                spam_on TINYINT NOT NULL DEFAULT 1,
                is_primary TINYINT NOT NULL DEFAULT 0,
                is_active TINYINT NOT NULL DEFAULT 1,
                created_at BIGINT NOT NULL,
                UNIQUE KEY slug_uq (slug),
                KEY user_idx (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}link_admins (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                link_id INT NOT NULL,
                user_id BIGINT NOT NULL,
                perms VARCHAR(64) NOT NULL DEFAULT 'view,reply',
                created_at BIGINT NOT NULL,
                UNIQUE KEY link_user_uq (link_id, user_id),
                KEY user_idx (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}messages (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                link_id INT NULL,
                from_id BIGINT NOT NULL,
                to_id BIGINT NOT NULL,
                body TEXT NULL,
                media TEXT NULL,
                media_type VARCHAR(16) NULL,
                media_file_id VARCHAR(255) NULL,
                reply_to BIGINT NULL,
                seen TINYINT NOT NULL DEFAULT 0,
                reaction VARCHAR(16) NULL,
                created_at BIGINT NOT NULL,
                KEY to_idx (to_id, seen),
                KEY from_idx (from_id),
                KEY link_idx (link_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}blocks (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT NOT NULL,
                blocked_id BIGINT NOT NULL,
                created_at BIGINT NOT NULL,
                UNIQUE KEY pair_uq (user_id, blocked_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}channels (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT NOT NULL,
                chat_id VARCHAR(64) NOT NULL,
                title VARCHAR(128) NULL,
                link VARCHAR(255) NULL,
                created_at BIGINT NOT NULL,
                UNIQUE KEY user_chat_uq (user_id, chat_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}reports (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                reporter_id BIGINT NOT NULL,
                message_id BIGINT NOT NULL,
                reason VARCHAR(255) NULL,
                handled TINYINT NOT NULL DEFAULT 0,
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                assigned_to BIGINT NULL,
                note TEXT NULL,
                decision_reason VARCHAR(255) NULL,
                created_at BIGINT NOT NULL,
                KEY handled_idx (handled),
                KEY status_idx (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}logs (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                actor_id BIGINT NULL,
                action VARCHAR(64) NOT NULL,
                meta TEXT NULL,
                ip VARCHAR(45) NULL,
                created_at BIGINT NOT NULL,
                KEY action_idx (action),
                KEY actor_idx (actor_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}settings (
                k VARCHAR(64) NOT NULL PRIMARY KEY,
                v TEXT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}spam (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT NOT NULL,
                hash CHAR(64) NOT NULL,
                created_at BIGINT NOT NULL,
                KEY user_time_idx (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}sessions (
                id CHAR(64) NOT NULL PRIMARY KEY,
                user_id BIGINT NOT NULL,
                created_at BIGINT NOT NULL,
                expires_at BIGINT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}plaques (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT NOT NULL,
                name VARCHAR(64) NOT NULL,
                earned_at BIGINT NOT NULL,
                KEY user_idx (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}star_payments (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT NOT NULL,
                charge_id VARCHAR(128) NOT NULL,
                amount INT NOT NULL,
                days INT NOT NULL,
                created_at BIGINT NOT NULL,
                UNIQUE KEY charge_uq (charge_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}rate_limits (
                k VARCHAR(191) NOT NULL PRIMARY KEY,
                window_start BIGINT NOT NULL,
                hits INT NOT NULL DEFAULT 0,
                updated_at BIGINT NOT NULL,
                KEY window_idx (window_start)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

                        "CREATE TABLE IF NOT EXISTS {p}webhook_updates (
                    update_id BIGINT NOT NULL PRIMARY KEY,
                    created_at BIGINT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS {p}stranger_sessions (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user1 BIGINT NOT NULL,
                user2 BIGINT NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT 'active',
                created_at BIGINT NOT NULL,
                ended_at BIGINT NULL,
                KEY user1_idx (user1),
                KEY user2_idx (user2)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS {p}stranger_queue (
                user_id BIGINT NOT NULL PRIMARY KEY,
                gender_filter VARCHAR(10) NULL,
                joined_at BIGINT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}roles (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(32) NOT NULL,
                name VARCHAR(64) NOT NULL,
                description VARCHAR(255) NULL,
                is_system TINYINT NOT NULL DEFAULT 0,
                created_at BIGINT NOT NULL,
                UNIQUE KEY slug_uq (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}permissions (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(64) NOT NULL,
                name VARCHAR(64) NOT NULL,
                description VARCHAR(255) NULL,
                created_at BIGINT NOT NULL,
                UNIQUE KEY slug_uq (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}role_permissions (
                role_id INT NOT NULL,
                permission_slug VARCHAR(64) NOT NULL,
                created_at BIGINT NOT NULL,
                PRIMARY KEY (role_id, permission_slug),
                KEY perm_idx (permission_slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}user_roles (
                user_id BIGINT NOT NULL,
                role_id INT NOT NULL,
                assigned_by BIGINT NULL,
                assigned_at BIGINT NOT NULL,
                PRIMARY KEY (user_id, role_id),
                KEY role_idx (role_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}audit_logs (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                actor_id BIGINT NULL,
                actor_role VARCHAR(32) NULL,
                action VARCHAR(64) NOT NULL,
                target_type VARCHAR(32) NULL,
                target_id VARCHAR(64) NULL,
                reason VARCHAR(255) NULL,
                result VARCHAR(16) NOT NULL DEFAULT 'success',
                meta TEXT NULL,
                ip VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at BIGINT NOT NULL,
                KEY action_idx (action),
                KEY actor_idx (actor_id),
                KEY target_idx (target_type, target_id),
                KEY created_idx (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}migrations (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                version VARCHAR(32) NOT NULL,
                name VARCHAR(128) NOT NULL,
                checksum CHAR(64) NULL,
                applied_at BIGINT NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT 'applied',
                UNIQUE KEY version_uq (version)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}broadcast_campaigns (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                creator_id BIGINT NOT NULL,
                title VARCHAR(128) NULL,
                message_text TEXT NOT NULL,
                filters TEXT NULL,
                status VARCHAR(16) NOT NULL DEFAULT 'draft',
                total_recipients INT NOT NULL DEFAULT 0,
                sent_count INT NOT NULL DEFAULT 0,
                failed_count INT NOT NULL DEFAULT 0,
                created_at BIGINT NOT NULL,
                started_at BIGINT NULL,
                finished_at BIGINT NULL,
                KEY status_idx (status),
                KEY creator_idx (creator_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS {p}broadcast_queue (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                campaign_id BIGINT NOT NULL,
                user_id BIGINT NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                attempts INT NOT NULL DEFAULT 0,
                last_error VARCHAR(255) NULL,
                created_at BIGINT NOT NULL,
                sent_at BIGINT NULL,
                KEY campaign_status_idx (campaign_id, status),
                KEY user_idx (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
    }

    public static function install(): array
    {
        $done = [];
        foreach (self::statements() as $sql) {
            Db::pdo()->exec(Db::sql($sql));
            if (preg_match('/CREATE TABLE IF NOT EXISTS \{p\}([a-z_]+)/i', $sql, $m)) {
                $done[] = $m[1];
            }
        }
        return $done;
    }

    /** مهاجرت: افزودن ستون‌ها/جدول‌های جدید به دیتابیس موجود */
    public static function migrate(): array
    {
        $done = [];
        // ستون‌های جدید users
        $userCols = [
            'hide_name'   => "ALTER TABLE {p}users ADD COLUMN hide_name TINYINT NOT NULL DEFAULT 0",
            'tagging_on'  => "ALTER TABLE {p}users ADD COLUMN tagging_on TINYINT NOT NULL DEFAULT 0",
            'user_level'  => "ALTER TABLE {p}users ADD COLUMN user_level VARCHAR(16) NOT NULL DEFAULT 'normal'",
            'whisper_enabled' => "ALTER TABLE {p}users ADD COLUMN whisper_enabled TINYINT NOT NULL DEFAULT 1",
            'gender' => "ALTER TABLE {p}users ADD COLUMN gender VARCHAR(10) NULL DEFAULT NULL",
            'stranger_visible' => "ALTER TABLE {p}users ADD COLUMN stranger_visible TINYINT NOT NULL DEFAULT 1",
            'last_stranger_partner' => "ALTER TABLE {p}users ADD COLUMN last_stranger_partner BIGINT NULL",
        ];
        // Make lang nullable for language selection on first start
        try {
            Db::pdo()->exec(Db::sql("ALTER TABLE {p}users MODIFY COLUMN lang VARCHAR(5) NULL DEFAULT NULL"));
            $done[] = 'users.lang_nullable';
        } catch (Throwable $e) {
            error_log('migrate users.lang_nullable: ' . $e->getMessage());
        }
        foreach ($userCols as $col => $sql) {
            try {
                $exists = Db::value(
                    "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
                    [Db::prefix() . 'users', $col]
                );
                if ((int) $exists === 0) {
                    Db::pdo()->exec(Db::sql($sql));
                    $done[] = 'users.' . $col;
                }
            } catch (Throwable $e) {
                error_log('migrate users.' . $col . ': ' . $e->getMessage());
            }
        }
        // ستون جدید links
        try {
            $exists = Db::value(
                "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
                [Db::prefix() . 'links', 'is_active']
            );
            if ((int) $exists === 0) {
                Db::pdo()->exec(Db::sql("ALTER TABLE {p}links ADD COLUMN is_active TINYINT NOT NULL DEFAULT 1"));
                $done[] = 'links.is_active';
            }
        } catch (Throwable $e) {
            error_log('migrate links.is_active: ' . $e->getMessage());
        }
        // جدول plaques
        try {
            $exists = Db::value(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
                [Db::prefix() . 'plaques']
            );
            if ((int) $exists === 0) {
                Db::pdo()->exec(Db::sql("CREATE TABLE IF NOT EXISTS {p}plaques (
                    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    user_id BIGINT NOT NULL,
                    name VARCHAR(64) NOT NULL,
                    earned_at BIGINT NOT NULL,
                    KEY user_idx (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"));
                $done[] = 'plaques';
            }
        } catch (Throwable $e) {
            error_log('migrate plaques: ' . $e->getMessage());
        }
        // rate_limits
        try {
            $exists = Db::value(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
                [Db::prefix() . 'rate_limits']
            );
            if ((int) $exists === 0) {
                Db::pdo()->exec(Db::sql("CREATE TABLE IF NOT EXISTS {p}rate_limits (
                    k VARCHAR(191) NOT NULL PRIMARY KEY,
                    window_start BIGINT NOT NULL,
                    hits INT NOT NULL DEFAULT 0,
                    updated_at BIGINT NOT NULL,
                    KEY window_idx (window_start)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"));
                $done[] = 'rate_limits';
            }
        } catch (Throwable $e) {
            error_log('migrate rate_limits: ' . $e->getMessage());
        }
        // reports.status column
        try {
            $exists = Db::value(
                "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
                [Db::prefix() . 'reports', 'status']
            );
            if ((int) $exists === 0) {
                Db::pdo()->exec(Db::sql("ALTER TABLE {p}reports ADD COLUMN status VARCHAR(16) NOT NULL DEFAULT 'pending'"));
                Db::run("UPDATE {p}reports SET status = IF(handled = 1, 'resolved', 'pending')");
                $done[] = 'reports.status';
            }
        } catch (Throwable $e) {
            error_log('migrate reports.status: ' . $e->getMessage());
        }
        // reports.assigned_to, notes
        foreach (['assigned_to' => "ALTER TABLE {p}reports ADD COLUMN assigned_to BIGINT NULL", 'note' => "ALTER TABLE {p}reports ADD COLUMN note TEXT NULL", 'decision_reason' => "ALTER TABLE {p}reports ADD COLUMN decision_reason VARCHAR(255) NULL"] as $col => $sql) {
            try {
                $exists = Db::value(
                    "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?",
                    [Db::prefix() . 'reports', $col]
                );
                if ((int) $exists === 0) {
                    Db::pdo()->exec(Db::sql($sql));
                    $done[] = 'reports.' . $col;
                }
            } catch (Throwable $e) {
                error_log('migrate reports.' . $col . ': ' . $e->getMessage());
            }
        }
        // webhook_updates
        try {
            $exists = Db::value(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
                [Db::prefix() . 'webhook_updates']
            );
            if ((int) $exists === 0) {
                Db::pdo()->exec(Db::sql("CREATE TABLE IF NOT EXISTS {p}webhook_updates (
                    update_id BIGINT NOT NULL PRIMARY KEY,
                    created_at BIGINT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"));
                $done[] = 'webhook_updates';
            }
        } catch (Throwable $e) {
            error_log('migrate webhook_updates: ' . $e->getMessage());
        }
        try {
            Db::run("DELETE FROM {p}settings WHERE k = 'webhook_secret_plain'");
        } catch (Throwable $e) {
            error_log('migrate cleanup secret: ' . $e->getMessage());
        }
        // Ensure all declared tables exist (idempotent)
        foreach (self::statements() as $sql) {
            if (!preg_match('/CREATE TABLE IF NOT EXISTS \{p\}([a-z_]+)/i', $sql, $m)) {
                continue;
            }
            $tbl = $m[1];
            try {
                $exists = Db::value(
                    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
                    [Db::prefix() . $tbl]
                );
                if ((int) $exists === 0) {
                    Db::pdo()->exec(Db::sql($sql));
                    $done[] = $tbl;
                }
            } catch (Throwable $e) {
                error_log('migrate table ' . $tbl . ': ' . $e->getMessage());
            }
        }
        // Seed RBAC defaults
        try {
            self::seedRbac();
        } catch (Throwable $e) {
            error_log('seedRbac: ' . $e->getMessage());
        }
        return $done;
    }

    public static function defaults(): void
    {
        $defaults = [
            'bot_enabled'      => '1',
            'welcome_text'     => "سلام 👋\nبه راست‌چت خوش آمدی.\nاینجا می‌توانی حرف دلت را بی‌نام بگویی و بی‌نام بشنوی.",
            'filter_words'     => 'کلمه۱,کلمه۲',
            'filter_adult'     => '1',
            'report_channel'   => '',
            'maintenance_text' => 'ربات موقتا در دسترس نیست.',
        ];
        foreach ($defaults as $k => $v) {
            Db::run("INSERT IGNORE INTO {p}settings (k, v) VALUES (?, ?)", [$k, $v]);
        }
    }

    /** آیا جدول‌های نسخه ۱ وجود دارند؟ */
    public static function hasV1(): bool
    {
        try {
            $n = Db::value(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'user'"
            );
            return (int) $n > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * مهاجرت داده‌های نسخه ۱ به جدول‌های rc_*.
     * تکرارپذیر است و داده تکراری نمی‌سازد.
     */
    public static function migrateV1(): array
    {
        $stats = ['users' => 0, 'links' => 0, 'messages' => 0, 'blocks' => 0, 'channels' => 0];
        if (!self::hasV1()) {
            return $stats;
        }
        $now = time();

        $users = Db::all("SELECT * FROM `user`");
        foreach ($users as $u) {
            $id = (int) $u['id'];
            if ($id <= 0) {
                continue;
            }
            $exists = Db::one("SELECT id FROM {p}users WHERE id = ? LIMIT 1", [$id]);
            if ($exists) {
                continue;
            }
            $uname = null;
            $raw = trim((string) ($u['username'] ?? ''));
            if ($raw !== '' && H::validUsername($raw)) {
                $taken = Db::one("SELECT id FROM {p}users WHERE username = ? LIMIT 1", [$raw]);
                if (!$taken) {
                    $uname = $raw;
                }
            }
            Db::run(
                "INSERT IGNORE INTO {p}users (id, uid, username, display_name, is_admin, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [
                    $id,
                    H::uid8(),
                    $uname,
                    mb_substr((string) ($u['name'] ?? ''), 0, 64),
                    H::isAdmin($id) ? 1 : 0,
                    (int) ($u['create_at'] ?? $now),
                    (int) ($u['update_at'] ?? $now),
                ]
            );
            $stats['users']++;

            $slug = trim((string) ($u['link'] ?? ''));
            if ($slug !== '' && H::validSlug($slug)) {
                $taken = Db::one("SELECT id FROM {p}links WHERE slug = ? LIMIT 1", [$slug]);
                if (!$taken) {
                    Db::run(
                        "INSERT INTO {p}links (user_id, slug, is_primary, created_at) VALUES (?, ?, 1, ?)",
                        [$id, $slug, $now]
                    );
                    $stats['links']++;
                }
            }
        }

        $msgs = Db::all("SELECT * FROM `messages` ORDER BY id ASC LIMIT 20000");
        foreach ($msgs as $m) {
            $from = (int) $m['from'];
            $to   = (int) $m['to'];
            if ($from <= 0 || $to <= 0) {
                continue;
            }
            Db::run(
                "INSERT INTO {p}messages (from_id, to_id, body, media_type, media_file_id, seen, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [
                    $from,
                    $to,
                    (string) ($m['message'] ?? ''),
                    $m['attachment_type'] ?: null,
                    $m['attachment'] ?: null,
                    (($m['status'] ?? '') === 'seen') ? 1 : 0,
                    $now,
                ]
            );
            $stats['messages']++;
        }

        $blocks = Db::all("SELECT * FROM `block_user`");
        foreach ($blocks as $b) {
            Db::run(
                "INSERT IGNORE INTO {p}blocks (user_id, blocked_id, created_at) VALUES (?, ?, ?)",
                [(int) $b['from'], (int) $b['to'], $now]
            );
            $stats['blocks']++;
        }

        $chans = Db::all("SELECT * FROM `channels`");
        foreach ($chans as $c) {
            $chatId = (string) ($c['idoruser'] ?? '');
            if ($chatId === '') {
                continue;
            }
            $owner = Db::value("SELECT id FROM {p}users ORDER BY id ASC LIMIT 1");
            Db::run(
                "INSERT IGNORE INTO {p}channels (user_id, chat_id, link, created_at) VALUES (?, ?, ?, ?)",
                [(int) ($owner ?? 0), $chatId, (string) ($c['link'] ?? ''), $now]
            );
            $stats['channels']++;
        }

        H::setSetting('migrated_v1_at', (string) $now);
        return $stats;
    }

    /** Seed default roles and permissions (idempotent) */
    public static function seedRbac(): void
    {
        $roles = [
            ['super_admin', 'Super Admin', 'دسترسی کامل', 1],
            ['admin', 'Admin', 'مدیریت کاربران، پیام‌ها، لینک‌ها، گزارش‌ها', 1],
            ['moderator', 'Moderator', 'رسیدگی به گزارش‌ها و Moderation', 1],
            ['support', 'Support', 'پشتیبانی کاربران', 1],
            ['analyst', 'Analyst', 'فقط خواندنی آمار و گزارش‌ها', 1],
        ];
        foreach ($roles as [$slug, $name, $desc, $sys]) {
            Db::run(
                "INSERT IGNORE INTO {p}roles (slug, name, description, is_system, created_at) VALUES (?, ?, ?, ?, ?)",
                [$slug, $name, $desc, $sys, time()]
            );
        }
        $perms = [
            'admin.panel', 'users.view', 'users.edit', 'users.ban', 'users.delete',
            'messages.view', 'messages.delete', 'reports.view', 'reports.handle', 'reports.escalate',
            'links.view', 'links.manage', 'payments.view', 'payments.reconcile',
            'settings.view', 'settings.edit', 'audit.view', 'broadcast.create', 'broadcast.send',
            'stats.view',
        ];
        foreach ($perms as $p) {
            Db::run(
                "INSERT IGNORE INTO {p}permissions (slug, name, description, created_at) VALUES (?, ?, ?, ?)",
                [$p, $p, null, time()]
            );
        }
        // Role -> permission mapping
        $map = [
            'super_admin' => $perms,
            'admin' => ['admin.panel', 'users.view', 'users.edit', 'users.ban', 'messages.view', 'messages.delete', 'reports.view', 'reports.handle', 'links.view', 'links.manage', 'stats.view', 'broadcast.create'],
            'moderator' => ['admin.panel', 'messages.view', 'reports.view', 'reports.handle', 'reports.escalate', 'users.view'],
            'support' => ['admin.panel', 'users.view', 'messages.view', 'reports.view', 'stats.view'],
            'analyst' => ['stats.view', 'reports.view'],
        ];
        foreach ($map as $roleSlug => $permList) {
            $role = Db::one("SELECT id FROM {p}roles WHERE slug = ? LIMIT 1", [$roleSlug]);
            if (!$role) {
                continue;
            }
            $roleId = (int) $role['id'];
            foreach ($permList as $perm) {
                Db::run(
                    "INSERT IGNORE INTO {p}role_permissions (role_id, permission_slug, created_at) VALUES (?, ?, ?)",
                    [$roleId, $perm, time()]
                );
            }
        }
        // Assign super_admin role to configured admin IDs
        $adminIds = H::$cfg['admin']['ids'] ?? [];
        $superRole = Db::one("SELECT id FROM {p}roles WHERE slug = 'super_admin' LIMIT 1");
        if ($superRole) {
            $rid = (int) $superRole['id'];
            foreach ($adminIds as $aid) {
                $aid = (int) $aid;
                if ($aid <= 0) {
                    continue;
                }
                Db::run(
                    "INSERT IGNORE INTO {p}user_roles (user_id, role_id, assigned_by, assigned_at) VALUES (?, ?, NULL, ?)",
                    [$aid, $rid, time()]
                );
            }
        }
    }
}
