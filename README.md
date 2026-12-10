# RastChat (RooRast)

Anonymous messaging platform for Telegram, built with PHP, MySQL/MariaDB and PDO.

## Security notes

- Webhook requests require a configured secret token.
- Telegram Login Widget data is validated with `auth_date` freshness.
- Web panel sessions use secure cookie attributes and CSRF protection.
- Message delivery preserves sender anonymity in normal UI.
- Rate limiting is stored atomically in the database.
- Uploaded diagnostic files must not be deployed.

## Testing

Run the test suite with a configured `config.local.php`:

```bash
php tests/run.php
```

## Deployment

Deploy the repository files to the cPanel application directory. Keep `config.local.php` on the server only; never commit it. Run `install.php` once for a new installation.

## Documentation

See ARCHITECTURE.md, DATABASE.md, SECURITY.md, FEATURES.md, DEPLOYMENT.md, BACKUP_RESTORE.md, ADMIN_PANEL.md, CRON.md, TESTING.md, CHANGELOG.md, README.fa.md.
