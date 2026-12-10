# Changelog

## [2.1.0] - 2026-12-10

### Added
- RBAC system (roles, permissions, user_roles, role_permissions)
- Audit logging (audit_logs table, Audit class)
- Migration system (migrations table, MigrationRunner)
- Broadcast queue (broadcast_campaigns, broadcast_queue, Broadcast class)
- Admin panel pages: audit, broadcasts, payments, roles
- Security headers in bootstrap
- User/message/report search, filter, pagination in panel
- Report workflow (pending/reviewing/resolved/rejected/escalated)

### Fixed
- Infinite recursion in H::isAdmin (Rbac::hasRole circular call)
- Schema settings column name (key → k)
- Webhook /start hang

### Removed
- Gender setting leftover (removed anonymous chat feature)
- Debug/test files from production

### Changed
- Settings table uses `k` column (not `key`)
- H::isAdmin checks config admins first, then RBAC
