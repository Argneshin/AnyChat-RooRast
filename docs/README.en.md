# RooRast Anonymous Chat — Full Documentation (English)

> RooRast Anonymous Chat source | Argneshin Team project
> Maker: DevParsi
> https://t.me/DevParsi [maker] — https://t.me/Argneshin [team]

Version: 2
Language: PHP 8.0 or newer
Database: MySQL 5.7 or newer / MariaDB 10.3 or newer

---

## 1. What this bot does

"RooRast Anonymous Chat" is a Telegram bot for anonymous messages.

- Each user gets a personal link.
- Other people use that link to send a message without seeing the name or ID.
- A user can send an anonymous message to a "special contact".
- A user can buy a short custom link.
- A user can top up the account with a payment gateway.
- The admin has a full panel: stats, broadcast, users, channel lock, admins and gateway settings.

---

## 2. File list

```
.
├── bot.php              Main bot logic and Telegram webhook
├── config.php           Settings: token, database, admin, prices
├── README.md            Project title (AnyChat-RooRast)
├── LICENSE
├── docs/
│   ├── README.fa.md     Persian version
│   └── README.en.md     This file
├── AGENTS.fa.md         Coding agent guide (Persian)
├── AGENTS.en.md         Coding agent guide (English)
├── lib/
│   ├── .htaccess        Blocks web access to this folder
│   ├── index.php        Empty file to stop folder listing
│   ├── jdf.php          Jalali date conversion
│   ├── table.php        Creates the tables (one-time install)
│   └── daily.php        Cron: broadcast and link cleanup
├── pay/
│   ├── index.php        Creates a payment invoice
│   ├── callback.php     Return page from the gateway
│   ├── webhook.php      Receives payment notifications
│   ├── gateway.php      Shared gateway functions
│   └── error.php        Payment error page
└── web/
    └── index.php        Empty file
```

---

## 3. Requirements

| Item | Minimum |
|---|---|
| PHP | 8.0 (8.2 or 8.3 recommended) |
| PHP extensions | `mysqli`, `curl`, `json`, `mbstring` |
| MySQL / MariaDB | 5.7 / 10.3 |
| HTTPS | Required (Telegram and the gateway accept HTTPS only) |
| Cron access | For `lib/daily.php` |

Quick check on the server:

```bash
php -v
php -m | grep -E 'mysqli|curl|json|mbstring'
```

---

## 4. Step-by-step install

### Step 1 — Create the bot in Telegram

1. Send a message to `@BotFather`.
2. Send `/newbot`.
3. Choose a name and a username.
4. Save the token. It goes into `config.php`.

### Step 2 — Create the database

Make a MySQL database in the hosting panel and note these four values:

- database name
- database user
- database password
- host (usually `localhost`)

### Step 3 — Upload the files

Upload all files into one folder on the domain. Example:

```
https://example.com/Chat/
```

This address must match `$web` in `config.php` exactly. No trailing `/`.

### Step 4 — Set `config.php`

| Variable | Meaning | Example |
|---|---|---|
| `API_KEY` | Bot token from BotFather | `123456:ABC-DEF...` |
| `$admin` | Numeric ID of the main admin. **Digits only** | `267785153` |
| `$channel` | Channel ID (no @) | `mychannel` |
| `$usernamebot` | Bot username (no @) | `MyBot` |
| `$web` | Full URL of the source folder | `https://example.com/Chat` |
| `$botname` | Display name of the bot | `RooRast Anonymous Chat` |
| `$support` | Support username (no @) | `MySupport` |
| `$installKey` | Table install key. **Change it** | a long random string |
| `$webhookSecret` | Webhook security token. Empty = no check | a long random string |
| `$hadaddfuns` | Minimum top-up (Toman) | `1000` |
| `$maxaddfuns` | Maximum top-up (Toman) | `10000` |
| `$token_amount` | Price per missing letter | `100000` |
| `$start_token` | From this letter count, a custom link is free | `7` |
| `$dbuser` / `$dbpass` / `$dbname` | Database details | — |

> ⚠️ If `$installKey` stays `ChangeMe`, the table install is refused. This is on purpose.

### Step 5 — Install the tables

Open this in a browser:

```
https://example.com/Chat/lib/table.php?key=your_install_key
```

If you see "دیتابیس متصل و نصب شد .", the install is complete.

The file creates 13 tables:

`user`, `links`, `messages`, `buy`, `channels`, `admin`, `block`, `block_user`, `settings`, `sendall`, `gateway`, `payments`, `payment_events`

It also adds new columns to older installs:

- `user.step2`
- `settings.addfunslog`

> After the install, block access to `lib/table.php` or change `$installKey`.

### Step 6 — Set the Telegram webhook

```bash
curl -F "url=https://example.com/Chat/bot.php" \
     -F "secret_token=your_secret_token" \
     "https://api.telegram.org/bot<TOKEN>/setWebhook"
```

`secret_token` must equal `$webhookSecret` in `config.php`.

Check it:

```bash
curl "https://api.telegram.org/bot<TOKEN>/getWebhookInfo"
```

### Step 7 — Cron

One cron job every minute:

```
* * * * * /usr/bin/php /home/USER/public_html/Chat/lib/daily.php >/dev/null 2>&1
```

`lib/daily.php` runs in the command line only. It returns `403` from a browser.

Cron jobs:

1. Continues the broadcast, 100 users at a time.
2. Deletes one-time links older than 24 hours.

### Step 8 — Set the payment gateway

1. In the bot, with the admin account, send `/panel`.
2. "🤖 تنظیمات ربات" → "💳 تنظیمات درگاه".
3. Send "🔑 کلید API" (API key).
4. Send "🔒 کلید امنیتی" (security key).
5. Send "🌐 آدرس سرور" (server URL). It must start with `https://`.
6. Press "🔁 تغییر وضعیت" until it shows "🟢 فعال" (enabled).

Addresses to register in the gateway panel:

| Item | Address |
|---|---|
| Payment return | `https://example.com/Chat/pay/callback.php` |
| Payment notification (webhook) | `https://example.com/Chat/pay/webhook.php` |

> No key or address is in the source files. All values are stored in the `gateway` table.
> "🗑 حذف تنظیمات" (clear settings) deletes all values and turns the gateway off.

---

## 5. User commands and buttons

| Input | Action |
|---|---|
| `/start` | Welcome message and main menu |
| `/start <link>` | Opens a user's anonymous link |
| `/link` or "📬 لینک ناشناس من" | Creates and shows the personal link |
| `/newmsg` | Gets unread messages (up to 10 per call) |
| "💌 به مخاطب خاصم وصلم کن" | Connects to a user by forward or numeric ID |
| "👤 مدیریت حساب" | Balance, block list, silent mode, copy mode |
| "💳 شارژ حساب" | Creates a payment invoice |
| "📚 راهنما و پشتیبانی ☎️" | Help and support link |
| `/time` | Shows server time (admin only) |

### Silent mode

When on, other people cannot send anonymous messages to the user.

### Copy mode

When on, incoming messages are sent with `protect_content`, so the user cannot forward or copy them.

### One-time link

Created with "♻️ لینک یکبار مصرف". It is valid for 24 hours. Cron deletes it.

### Custom link

- Longer than `$start_token` letters: free.
- Equal or shorter: `$token_amount` Toman per missing letter.

---

## 6. Admin panel

Open it with `/panel` or the "👤 پنل مدیریت 👤" button. Admins only.

| Section | Action |
|---|---|
| 📊 آمار ربات | Users, online, new users, ping, load, memory, PHP version |
| 💬 بخش ارسال | Broadcast message and broadcast forward |
| 👤 بخش کاربران | Add/remove balance, block/unblock a user |
| 🤖 تنظیمات ربات | Section switches, gateway settings, channel lock, admin management |
| 💎 وضعیت ربات | Turn main menu, special contact, support, top-up, custom link on/off |
| 📣 مدیریت قفل ها | Add a public or private channel, list and delete |
| 👤 مدیریت ادمین ها | Add an admin by numeric ID, list and delete |

### Panel security notes

- The maker (the `$admin` value in `config.php`) is always an admin, even after removal from the `admin` table.
- The maker cannot be removed from the admin list.
- Adding an admin and blocking a user accept a valid numeric ID only (5 to 20 digits).
- A broadcast starts only when the previous one has finished.

---

## 7. Payment flow

```
User sends an amount
        │
        ▼
bot.php  ──►  pay/index.php  ──►  Invoice created on the gateway server
                                        │
                                        ▼
                                  User goes to the gateway
                                        │
                    ┌───────────────────┴───────────────────┐
                    ▼                                       ▼
        pay/callback.php                          pay/webhook.php
        (user returns)                            (gateway server notifies)
                    │                                       │
                    └──────────────► gw_mark_paid ◄────────┘
                                        │
                                        ▼
                              User balance increases once
```

### Key rules

1. **One payment, one top-up.** Done with `UPDATE ... WHERE status <> 'paid'` and an `affected_rows` check.
2. **Signature check.** The `X-Starbot-Signature-V2` header has the form `t=<timestamp>,v1=<hmac>`.
3. **Time window.** A time difference over 300 seconds is rejected.
4. **No duplicates.** The delivery ID is stored in `payment_events`.
5. **Amount check.** The notified amount must equal the invoice amount. If the stored amount is 0, it is accepted.
6. **Invoice limit.** Each user can have at most 3 open invoices in 10 minutes.
7. **Missing user.** If the user is not in the database, no money is recorded.

### Signature test

```php
$secret = 'your_security_key';
$t      = time();
$body   = '{"event":"invoice.confirmed"}';
$v1     = hash_hmac('sha256', $t . '.' . $body, $secret);
$header = "t=$t,v1=$v1";
```

---

## 8. Database tables

| Table | Purpose |
|---|---|
| `user` | Users: balance, step, link, modes |
| `links` | One-time links with creation time |
| `messages` | Anonymous messages: sender, receiver, text, file, status |
| `buy` | Custom link purchase history |
| `channels` | Join-lock channels |
| `admin` | Admin IDs |
| `block` | Users blocked from the bot |
| `block_user` | Blocks between users |
| `settings` | Bot on/off switches and top-up log |
| `sendall` | Broadcast queue |
| `gateway` | Payment gateway settings |
| `payments` | Invoices |
| `payment_events` | Notification delivery IDs to stop duplicates |

---

## 9. Security checklist

- [ ] `$installKey` is changed from `ChangeMe`.
- [ ] `$webhookSecret` is set.
- [ ] `setWebhook` was run with `secret_token`.
- [ ] `lib/.htaccess` is on the server and the `lib` folder is closed to the web.
- [ ] `display_errors` is off (set in `config.php`).
- [ ] HTTPS is active.
- [ ] Access to `lib/table.php` is closed after install.
- [ ] `$admin` is digits only, not `Admin`.
- [ ] The gateway key is only in the bot panel, not in a file.
- [ ] You have a database backup.

---

## 10. Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| Bot does not answer | Webhook is not set | Run `setWebhook` |
| `403` from `bot.php` | `secret_token` does not match `$webhookSecret` | Make the values equal |
| `403` from `lib/table.php` | Wrong install key | Fix `?key=` |
| "دیتابیس متصل و نصب شد" repeats | Install file is open | Close access |
| Database connection error | Wrong `config.php` values | Check the four database values |
| Payment done but no balance | Webhook or signature problem | Check the error log and `payments` |
| Broadcast is stuck | Cron does not run | Check the `lib/daily.php` cron |
| User stays in the join loop | Bot is not a channel admin | Make the bot a channel admin |
| One-time link is not deleted | Cron does not run | Check cron |

Errors go to the server `error_log`. `display_errors` is off so no details leak.

---

## 11. Version 2 changes

### Branding

- Same header in every file: "RooRast Anonymous Chat source | Argneshin Team project" and "Maker: DevParsi".
- No old brand name is left in the code.

### Payments

- The old payment gateway was removed completely.
- New gateway with the `gateway` table and an admin panel.
- No key or address in a file.
- Notification signature with HMAC-SHA256 and a time window.
- No double top-up, using `payments` and `payment_events`.
- Limit of 3 open invoices in 10 minutes.

### Security

- `esc()`, `esc_int()`, `esc_col()` stop SQL injection.
- `safe()` only escapes.
- `lib/.htaccess` closes web access to `lib`.
- `lib/daily.php` runs in CLI only.
- `lib/table.php` needs the install key and refuses `ChangeMe`.
- Telegram webhook `secret_token` is checked.
- `display_errors=0` and `log_errors=1`.

### Bug fixes

- The maker always stays an admin.
- A user row is created for admins so `step` is saved.
- `block_list` works with the reserved word `from`.
- `is_join` sends one join message only and initializes `$ar`.
- `check_join` and `is_join` do not lock a user out on a Telegram API error.
- `getChatstats` uses `bot()`, not `file_get_contents`.
- `/newmsg` no longer breaks the global `$message_id`.
- `protect_content` is a real boolean.
- Bot stats no longer fail on `sys_getloadavg` and `fsockopen`.
- Adding an admin and blocking a user accept digits only.
- Broadcast does not escape the text twice.
- A custom link resets `step` after it is saved.
- Top-up accepts numbers only.
- `/time` is admin only.
- The "RooRast" and "Argneshin" intro messages appear in the main menu only.
- Only the message receiver can reply to a message.
- A duplicate block is not stored.
- A double `@` in the top-up log and support link is fixed.
- `include` paths use `__DIR__`.
- `lib/table.php` stores the admin only with a numeric ID and does not break a re-install.
- `lib/daily.php` does not crash on an empty table.
- `pay/index.php` stores the invoice amount when the total is missing.
- `pay/webhook.php` accepts a stored amount of 0.
- `gw_mark_paid` does not record money for a missing user.

---

## 12. Credits

- Project: Argneshin Team
- Maker: DevParsi
- Bot: RooRast Anonymous Chat

The license is in the `LICENSE` file.
