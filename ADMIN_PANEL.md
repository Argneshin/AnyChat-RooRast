# Admin Panel

## Access

- URL: `web/panel/` (login via Telegram Login Widget or admin credentials).
- Permission: `admin.panel` required.

## Pages

- `index.php` — dashboard (real DB stats)
- `users.php` — search/filter/pagination/ban/role assignment
- `messages.php` — message list, search, filter
- `reports.php` — report workflow (pending/reviewing/resolved/rejected/escalated)
- `settings.php` — categorized settings
- `logs.php` — system logs (paginated)
- `audit.php` — audit logs (paginated/filter/search)
- `broadcasts.php` — campaigns and queue stats
- `payments.php` — star payments
- `roles.php` — roles and permissions (view)

## RBAC

Roles: super_admin, admin, moderator, support, analyst.
Permission checks in backend. Config admins always full access.
