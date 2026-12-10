# Database

## Prefix

All tables use prefix `rc_` (configurable). Table names in code use `{p}` placeholder.

## Key tables

users, links, link_admins, messages, blocks, channels, reports, logs, settings, spam, sessions, plaques, star_payments, rate_limits, webhook_updates, roles, permissions, role_permissions, user_roles, audit_logs, migrations, broadcast_campaigns, broadcast_queue.

## Migrations

- `migrations` table tracks applied versions.
- `MigrationRunner` runs versioned migrations with checksums.
- `Schema::migrate()` handles column/table additions idempotently.
- `Schema::seedRbac()` seeds roles/permissions (idempotent).

## Integrity

- Prepared statements for all queries.
- Unique constraints on uid, username, slug, charge_id, update_id.
- Foreign-key-like relations via indexes (InnoDB).
- Transactions for sensitive operations.

## Backup

- DB dump via mysqldump or cPanel backup.
- File backup of config and uploads.
- Timestamped naming; store outside public web root.
- Verify restore on a test database.
