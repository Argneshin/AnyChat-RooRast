# Deployment

## Prerequisites

- cPanel / Shared Hosting with PHP 8.x and MySQL/MariaDB
- Telegram bot token and webhook secret

## Steps

1. Upload repository files to application directory.
2. Create `config.local.php` on server (never commit).
3. Run `install.php` once.
4. Set Telegram webhook to `https://domain/path/bot.php` with secret token header.
5. Configure cron to hit `cron.php` periodically (e.g., every minute).

## Rollback

- Keep previous file backup and DB dump.
- Restore files + DB; re-run migrations are idempotent.

## Safety

- Never commit secrets.
- Remove debug/test files from production (`_*.php`, `tests/`).
- Verify webhook returns 200 after deploy.
- Check error log for PHP errors.
