# RooRast (RastChat) — راهنمای فارسی

پلتفرم پیام ناشناس از طریق تلگرام، ساخته‌شده با PHP، MySQL/MariaDB و PDO.
محیط استقرار: cPanel / Shared Hosting. بدون وابستگی به Node.js، Docker، Redis یا VPS.

## قابلیت اصلی

هر کاربر یک لینک اختصاصی دریافت می‌کند. دیگران از طریق این لینک به صورت ناشناس پیام می‌فرستند.
هویت فرستنده در UI عادی نمایش داده نمی‌شود.

## نصب

1. فایل‌ها را در پوشهٔ اپلیکیشن cPanel قرار دهید.
2. `config.local.php` را روی سرور بسازید (هرگز commit نکنید).
3. یک بار `install.php` را اجرا کنید.
4. Webhook تلگرام را به `bot.php` تنظیم کنید با Secret Token.

## تست

```bash
php tests/run.php
```

## استقرار

فایل‌های Repository را deploy کنید. `config.local.php` فقط روی سرور. Migrationها هنگام bootstrap اجرا می‌شوند.

## امنیت

- Webhook با Secret Header اعتبارسنجی می‌شود.
- Deduplication برای Updateهای تکراری.
- Rate Limiting اتمیک در دیتابیس.
- CSRF در فرم‌های پنل.
- Session secure cookie attributes.
- Prepared Statements برای تمام Queryها.
- RBAC با Default Deny.
- Audit Log مستقل.

## مستندات بیشتر

- ARCHITECTURE.md
- DATABASE.md
- SECURITY.md
- FEATURES.md
- DEPLOYMENT.md
- BACKUP_RESTORE.md
- ADMIN_PANEL.md
- CRON.md
- TESTING.md
- CHANGELOG.md
