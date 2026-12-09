# RastChat v2 — Full Documentation (English)

**Platform:** RooRast — RRast.ir
**Development team:** Argneshin
**Maker:** DevParsi
https://t.me/DevParsi
https://t.me/Argneshin

---

## 1) Overview

RastChat is a Telegram bot for anonymous chat. Version 2 rewrites version 1 in a modular, secure, professional way. It includes a web admin panel, an automatic installer, and the RooRast brand design system.

---

## 2) Requirements

- PHP 8.0+ (pdo_mysql, curl, json, mbstring)
- MySQL 5.7+ or MariaDB 10.3+
- HTTPS (for Telegram webhook and Login Widget)
- BotFather access

---

## 3) Installation

### Method 1: automatic installer (recommended)

1. Upload the `` folder to your host.
2. Open `https://domain/path/install.php` in a browser.
3. Fill in: bot token, admin ID, base URL, database details.
4. Click "Install". The installer creates tables, sets the webhook, and writes `config.local.php`.
5. Delete `install.php` after install.

### Method 2: manual

1. Copy `config.php` to `config.local.php` and fill in values.
2. Create a database.
3. Tables are created automatically by the installer. If needed, run Schema::install().
4. Set the webhook:

```
https://api.telegram.org/bot<TOKEN>/setWebhook?url=https://domain/path/bot.php&secret_token=<SECRET>
```

### Migration from v1

If version 1 tables (`user`, `messages`, `block_user`, `channels`) exist in the same database, the installer migrates them into `rc_*` tables. Migration is idempotent.

---

## 4) Folder structure

See `docs/README.fa.md` section 4.

---

## 5) Menus and UI

Main reply keyboard and settings inline menu match the v1 reference images. See the Persian doc for the full list.

---

## 6) Identity

- UID: fixed 8-character random id.
- Internal username: 4 to 32 chars, letters/numbers/underscore. Changeable up to 3 times.
- Anonymous link: `t.me/<BotUsername>?start=<slug>`, custom name, min 4 chars.

---

## 7) Per-link settings

Display name, welcome text, delivery mode, seen tick, reactions, safe mode (protect_content), sleep mode, advanced filter, anti-spam, admins, delete link.

---

## 8) Message flow

Anonymous send without link (whisper), reply, reactions, seen tick, media up to 10 files, anti-spam (5 identical in 5 min -> temp block).

---

## 9) Security

Prepared statements, validation, sanitize, rate limit, CSRF in web panel, full logging, safe mode, sleep mode, advanced filter, report to admin.

---

## 10) Web panel

URL: `https://domain/path/web/panel/`

Login via Telegram Login Widget. Only admins listed in config have access.

Pages: dashboard, users, messages, reports, logs, settings.

---

## 11) Cron

```
*/5 * * * * php /path/cron.php
```

---

## 12) Design system

All web pages use RooRast brand tokens. Mandatory footer on every page:

`𝐂𝐨𝐩𝐲𝐫𝐢𝐠𝐡𝐭 © 𝐀𝐫𝐠𝐧𝐞𝐬𝐡𝐢𝐧 · 𝐍𝐨 𝐌𝐚𝐠𝐢𝐜, 𝐍𝐨 𝐓𝐫𝐢𝐜𝐤𝐬, 𝐉𝐮𝐬𝐭 𝐃𝐞𝐯𝐏𝐚𝐫𝐬𝐢 & 𝐂𝐨𝐟𝐟𝐞𝐞`

---

## 13) Troubleshooting

- Webhook not responding: check secret_token.
- DB error: check config.local.php.
- Login Widget not working: set domain in BotFather (`/setdomain`).

---

## 14) Contact

- Maker: https://t.me/DevParsi
- Team: https://t.me/Argneshin
