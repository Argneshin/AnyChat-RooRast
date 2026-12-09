# RastChat v2 — راهنمای ایجنت (فارسی)

**پلتفرم:** RooRast (روراست) — RRast.ir
**تیم:** Argneshin (ارگنشین)
**سازنده:** DevParsi

---

## ۱) هویت پروژه

- محصول: RastChat | راست‌چت
- بخشی از پلتفرم RooRast (RRast.ir)
- تیم: Argneshin
- سازنده: DevParsi

---

## ۲) قوانین کلی

- زبان: PHP 8.0+، ساختار نسخه ۱ حفظ شده.
- دیتابیس: MySQL با prefix `rc_`، Prepared Statements.
- ماژولار: هر قابلیت در کلاس/فایل مستقل.
- امنیت: Validation، Sanitize، Rate Limit، CSRF در وب‌پنل، لاگ کامل.
- UI ترکیبی Inline + Reply Keyboard، RTL-first، Mobile-first.
- پنل مدیریت داخل ربات + وب‌پنل جدا.
- لاگ همه اقدامات حساس.

---

## ۳) فایل‌های کلیدی

- `bot.php` — نقطه ورود وبهوک
- `core/bootstrap.php` — راه‌اندازی
- `core/Db.php` — لایه DB
- `core/Telegram.php` — کلاینت API
- `core/Helpers.php` — توابع مشترک
- `core/Schema.php` — جدول‌ها و مهاجرت
- `core/Lang.php` — متن‌های دوزبانه
- `handlers/*.php` — هندلرها
- `web/` — وب‌پنل
- `install.php` — نصب‌کننده
- `cron.php` — کرون

---

## ۴) Design System

- Pearl White #FFFDF9 + Autumn Orange #F58220
- فوتر اجباری روی همه صفحات وب: `𝐂𝐨𝐩𝐲𝐫𝐢𝐠𝐡𝐭 © 𝐀𝐫𝐠𝐧𝐞𝐬𝐡𝐢𝐧 · 𝐍𝐨 𝐌𝐚𝐠𝐢𝐜, 𝐍𝐨 𝐓𝐫𝐢𝐜𝐤𝐬, 𝐉𝐮𝐬𝐭 𝐃𝐞𝐯𝐏𝐚𝐫𝐬𝐢 & 𝐂𝐨𝐟𝐟𝐞𝐞`
- Radius: 8/12/16/24

---

## ۵) نام‌ها و امضاها

- امضای `jdf.scr.ir`، `$web` و آیدی‌های نمونه دست نخورند.
- هیچ نامی از درگاه پرداخت در ربات و فایل‌ها نیاید.
- اسم سازنده: DevParsi (فقط لاتین). تیم: Argneshin (فارسی: ارگنشین).

---

## ۶) قوانین توسعه

- هر تغییر در DB باید migration داشته باشد.
- هر صفحه وب باید فوتر اجباری را داشته باشد.
- هر کنش حساس باید لاگ شود.
- Prepared Statements اجباری.
- CSRF در همه فرم‌های وب‌پنل.
- Rate limit روی اقدامات کاربر.

---

## ۷) تست

- `php -l` روی همه فایل‌های PHP
- تست دود با سرور داخلی
- بررسی وبهوک روی دامنه بعد از deploy

---

## ۸) تماس

- سازنده: https://t.me/DevParsi
- تیم: https://t.me/Argneshin
