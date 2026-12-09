# AnyChat-RooRast

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

- سازنده: https://t.me/DevParsi
- تیم: https://t.me/Argneshin

RastChat (راست‌چت) نسخه ۲: ربات تلگرامی گفتگوی ناشناس، ماژولار، با وب‌پنل مدیریت، نصب‌کننده خودکار و مهاجرت از نسخه ۱.

---

## مستندات

| فایل | زبان | کار |
|---|---|---|
| [docs/README.fa.md](docs/README.fa.md) | فارسی | مستندات کامل نصب، پنل، پرداخت و عیب‌یابی |
| [docs/README.en.md](docs/README.en.md) | English | Full install, panel, payment and troubleshooting guide |
| [AGENTS.fa.md](AGENTS.fa.md) | فارسی | راهنمای ایجنت کدنویس |
| [AGENTS.en.md](AGENTS.en.md) | English | Coding agent guide |

---

## پیش‌نیازها

- PHP 8.0+ (پیشنهاد 8.2/8.3)
- افزونه‌های PHP: `pdo_mysql`, `curl`, `json`, `mbstring`
- MySQL یا MariaDB
- دامنه با SSL (HTTPS)

## نصب

1. فایل‌ها را روی هاست بگذار.
2. در مرورگر `install.php` را باز کن.
3. فیلدها را پر کن و «نصب» را بزن. نصب‌کننده جدول‌ها را می‌سازد، وبهوک را ست می‌کند و در پایان خودش را حذف می‌کند.
4. برای ورود به وب‌پنل، با حساب تلگرام ادمین در `web/panel/login.php` وارد شو.

## کرون

نصب‌کننده تلاش می‌کند کرون را خودکار ست کند. اگر نشد، این دستور را هر دقیقه اجرا کن:

```
* * * * * /usr/bin/php /path/to/cron.php >/dev/null 2>&1
```

ربات همچنین کارهای دوره‌ای را به صورت خودکار در هر درخواست انجام می‌دهد.

## ساختار

```
bot.php              نقطه ورود وبهوک
config.php           تنظیمات پیش‌فرض
core/                هسته (Db, Telegram, Helpers, Schema, Lang, bootstrap)
handlers/            هندلرهای ربات
web/                 صفحات وب و پنل
install.php          نصب‌کننده (بعد از نصب حذف می‌شود)
cron.php             کارهای دوره‌ای
```

## مجوز

AGPLv3. فایل `LICENSE` را ببین.