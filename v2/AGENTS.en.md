# RastChat v2 — Agent Guide (English)

**Platform:** RooRast — RRast.ir
**Team:** Argneshin
**Maker:** DevParsi

---

## 1) Project identity

- Product: RastChat | RastChat
- Part of the RooRast platform (RRast.ir)
- Team: Argneshin
- Maker: DevParsi

---

## 2) General rules

- Language: PHP 8.0+. Keep v1 structure.
- Database: MySQL with `rc_` prefix. Prepared statements.
- Modular: each feature in its own class/file.
- Security: validation, sanitize, rate limit, CSRF in web panel, full logging.
- UI: Inline + Reply Keyboard, RTL-first, Mobile-first.
- Admin panel inside bot + separate web panel.
- Log all sensitive actions.

---

## 3) Key files

- `bot.php` — webhook entry point
- `core/bootstrap.php` — bootstrap
- `core/Db.php` — DB layer
- `core/Telegram.php` — API client
- `core/Helpers.php` — shared helpers
- `core/Schema.php` — tables and migration
- `core/Lang.php` — bilingual strings
- `handlers/*.php` — handlers
- `web/` — web panel
- `install.php` — installer
- `cron.php` — cron

---

## 4) Design system

- Pearl White #FFFDF9 + Autumn Orange #F58220
- Mandatory footer on every web page: `𝐂𝐨𝐩𝐲𝐫𝐢𝐠𝐡𝐭 © 𝐀𝐫𝐠𝐧𝐞𝐬𝐡𝐢𝐧 · 𝐍𝐨 𝐌𝐚𝐠𝐢𝐜, 𝐍𝐨 𝐓𝐫𝐢𝐜𝐤𝐬, 𝐉𝐮𝐬𝐭 𝐃𝐞𝐯𝐏𝐚𝐫𝐬𝐢 & 𝐂𝐨𝐟𝐟𝐞𝐞`
- Radius: 8/12/16/24

---

## 5) Names and signatures

- Keep `jdf.scr.ir`, `$web`, and sample IDs unchanged.
- No payment gateway name anywhere in bot or files.
- Maker name: DevParsi (Latin only). Team: Argneshin.

---

## 6) Development rules

- Every DB change needs a migration.
- Every web page must have the mandatory footer.
- Every sensitive action must be logged.
- Prepared statements are mandatory.
- CSRF on all web panel forms.
- Rate limit on user actions.

---

## 7) Testing

- `php -l` on all PHP files.
- Smoke test with built-in server.
- Check webhook on domain after deploy.

---

## 8) Contact

- Maker: https://t.me/DevParsi
- Team: https://t.me/Argneshin
