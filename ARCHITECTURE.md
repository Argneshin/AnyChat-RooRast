# Architecture

## Stack

- PHP 8.x, PDO, MySQL/MariaDB
- Telegram Bot API (webhook)
- cPanel / Shared Hosting (no Node, Docker, Redis, VPS)

## Entry points

- `bot.php` — webhook handler (Telegram updates)
- `cron.php` — scheduled jobs (broadcast queue, cleanup)
- `install.php` — first-time setup
- `web/panel/*` — admin panel pages
- `tests/run.php` — test runner

## Core classes (core/)

- `Db` — PDO wrapper, prepared statements
- `Schema` — table definitions, migrations, seedRbac
- `Helpers` (H) — config, logging, settings, cron, isAdmin/hasPermission
- `Rbac` — role/permission service (Default Deny)
- `Audit` — audit log service (scrubbed metadata)
- `MigrationRunner` — versioned migrations
- `Broadcast` — broadcast queue service
- `Lang` — bilingual strings
- `Telegram` — Bot API client
- `bootstrap.php` — autoloading, security headers, migration

## Handlers (handlers/)

- `admin.php`, `ui.php`, `settings.php`, `links.php`, `messages.php`, `reports.php`, `blocks.php`, `channels.php`, `stars.php`, `plaques.php`, `shortcuts.php`

## Data flow (webhook)

1. Telegram POST → `bot.php`
2. Secret header validation
3. Update dedup (webhook_updates)
4. Route by message/callback_query
5. Handler processes, sends reply via Telegram API
6. Cron handles broadcast queue in batches

## RBAC

Tables: roles, permissions, role_permissions, user_roles.
Config admin IDs always have all permissions (backward compat).
Default deny; permission checks in backend.

## Audit

Table: audit_logs. Independent from system logs. Scrubs sensitive data. Pagination/filter/search in panel.

## Broadcast

Tables: broadcast_campaigns, broadcast_queue. DB-based queue with rate limiting, retry, flood control. Atomic cron lock.
