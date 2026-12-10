# Backup & Restore

## Database backup

```bash
mysqldump -u USER -p DBNAME > backup_$(date +%Y%m%d_%H%M%S).sql
```

## File backup

- Backup application directory (excluding cache).
- Backup `config.local.php` securely (not in Git).

## Restore

1. Restore DB from dump on a test database first.
2. Verify table counts and sample data.
3. Restore files.
4. Run `install.php` / migrations (idempotent).
5. Verify webhook and panel.

## Retention

- Keep at least 7 daily + 4 weekly backups.
- Store backups outside public web root.
- Test restore at least monthly.
