# AGENTS.en.md — Coding Agent Guide

> RooRast Anonymous Chat source | Argneshin Team project
> Maker: DevParsi
> https://t.me/DevParsi [maker] — https://t.me/Argneshin [team]

This file is for any AI or coding agent that works on this repository.
Read it fully before you change anything.

---

## 1. What the project is

A PHP Telegram bot for anonymous messages.

- Telegram entry: `bot.php` (webhook).
- Payment web entry: `pay/*.php`.
- Cron: `lib/daily.php`.
- Database install: `lib/table.php`.
- Settings: `config.php`.

There is no framework. Plain PHP + `mysqli` + `curl`.

---

## 2. Hard rules — do not change these

1. **Brand header.** Every PHP file must have this header:

```php
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/
```

2. **Maker name in Latin only:** `DevParsi`. Team name: `Argneshin` (Persian: «ارگنشین»).
3. **Bot name:** «چت ناشناس روراست».
4. **`README.md` title:** `AnyChat-RooRast`. Do not change it.
5. **Do not touch these values:**
   - the `jdf.scr.ir` signature in `lib/jdf.php`
   - the `$web` value in `config.php`
   - the sample IDs in texts: `267785153` and `-1009876262727`
6. **Payment gateway name.** No payment gateway name in code, comments, messages or files.
   The server URL and keys live in the `gateway` table only.
7. **Old gateway.** Do not bring back any file or code from the old payment gateway.
8. **Signature header.** `X-Starbot-Signature-V2` is a protocol name, not a brand. Do not change it.
9. **No new dependencies.** Do not add a library, composer package or CDN.
10. **No unrequested behavior change.** Change only what was asked.

---

## 3. Structure and file duties

| File | Duty | Do not change |
|---|---|---|
| `config.php` | Token, database, admin, prices | Variable names |
| `bot.php` | All bot logic | Handler order |
| `lib/table.php` | Creates 13 tables | Table and column names |
| `lib/daily.php` | Cron | The `PHP_SAPI !== 'cli'` guard |
| `lib/jdf.php` | Jalali date | The `jdf.scr.ir` signature |
| `pay/index.php` | Creates an invoice | The 3-invoice limit |
| `pay/callback.php` | Return page | — |
| `pay/webhook.php` | Payment notification | Signature check and dedupe |
| `pay/gateway.php` | Gateway functions | The `gw_*` function names |
| `pay/error.php` | Error page | — |
| `lib/.htaccess` | Closes `lib` | — |

---

## 4. Code contracts

### SQL

Always use these three functions:

```php
esc($value)               // escapes a string
esc_int($value)           // casts to int
esc_col($value, $allowed) // returns an allowed value, else null
```

- `safe()` only escapes. It is not enough for safe SQL, but do not change its behavior.
- Never put a string into a query without escaping.
- Never take a column name from user input. Use `esc_col()` only.
- Write MySQL reserved words with backticks: `` `from` ``, `` `to` ``, `` `key` ``, `` `text` ``.

### Telegram

```php
bot($method, $params)     // API request
bot_msg_id($response)     // message ID or 0
```

- Never read `->result->message_id` directly. Use `bot_msg_id()`.
- `bot()` can return `null`. Always check `is_object()`.

### User state machine

- `user.step` holds the state.
- Combined values use `|`: `send_pm|123`, `send_answer|45`.
- Always cast with `(string)` before `strpos` on `step`.
- Reset `step` to `'none'` when a task ends.
- A user row is created for admins automatically. Do not remove that.

### Authorization

- Admin: `$admin['admin'] == $from_id`.
- Maker: `$creator` from `config.php`. Always an admin.
- Every admin handler must check admin.
- Every admin `step` handler must also check `$tc == 'private'`.

### Payments

- `gw_mark_paid()` is the only place that increases a balance.
- Keep it with `WHERE status <> 'paid'` and an `affected_rows` check.
- Check the signature with `gw_verify()`. Do not shorten the 300 second window.
- `payment_events` stops duplicates. Do not remove it.
- Always compare the amount with the invoice amount.

---

## 5. Sensitive spots

These places had real bugs. Be careful when you change them.

| Spot | Risk |
|---|---|
| `check_join()` / `is_join()` | A Telegram API error must not lock a user out |
| `$message_id` in `/newmsg` | Saved and restored with `$tg_message_id` |
| `block_list` | The word `from` needs backticks |
| `sendtoall` | The text must not be escaped twice |
| `set_link` | `step` must reset after saving |
| `addadmin` / `block` | Numeric ID only, 5 to 20 digits |
| `gw_mark_paid` | A missing user must not get money |
| `lib/table.php` | A re-install must not fail |
| `lib/daily.php` | An empty table must not crash |

---

## 6. How to test

### 1. Syntax check

```bash
for f in bot.php config.php lib/*.php pay/*.php web/*.php; do php -l "$f"; done
```

All must print `No syntax errors detected`.

### 2. Smoke test without a database

Make a temporary folder with a fake `config.php`:

- a `FakeConnect` class with `query()`, `real_escape_string()`, `set_charset()`
- the functions `mysqli_query`, `mysqli_fetch_assoc`, `mysqli_num_rows`, `mysqli_more_results`, `mysqli_next_result`
- an `index.php` with `require __DIR__ . '/bot.php';`

Then start a server and send some updates:

```bash
php -S 127.0.0.1:8921 -t .
curl -X POST -H 'Content-Type: application/json' \
  -d '{"update_id":1,"message":{"message_id":10,"from":{"id":1,"first_name":"A"},"chat":{"id":1,"type":"private"},"text":"/start"}}' \
  http://127.0.0.1:8921/index.php
```

Updates to test:

- `/start`
- `/start it-abc-def`
- `/link`
- `/newmsg`
- `/panel`
- `/time`
- the text «روراست»
- callback `block_list`
- callback `gw_toggle`
- «💳 تنظیمات درگاه»
- «📊 آمار ربات 📊»

All must return `200` and `error_log` must stay empty.

### 3. Signature test

```php
$secret = 'test';
$t = 1767225600;
$body = '{}';
$v1 = hash_hmac('sha256', $t . '.' . $body, $secret);
```

`gw_verify($body, "t=$t,v1=$v1", $secret, $t)` must return `true`.
With `$t + 301` it must return `false`.

### 4. Telegram webhook test

- No `X-Telegram-Bot-Api-Secret-Token` header: `403`
- Correct header: `200`
- Wrong header: `403`

---

## 7. Checklist before a commit

- [ ] `php -l` passes on every file.
- [ ] The smoke test returns `200` and the error log is empty.
- [ ] A new file has the brand header.
- [ ] No payment gateway name is in the code.
- [ ] No key or password is in a file.
- [ ] A new query is escaped.
- [ ] A new handler checks admin.
- [ ] A new `step` resets when the task ends.
- [ ] `docs/README.fa.md` and `docs/README.en.md` are up to date.
- [ ] `AGENTS.fa.md` and `AGENTS.en.md` are up to date.

---

## 8. Forbidden work

- Adding a framework, composer package or CDN.
- Adding a page, panel or button that was not asked for.
- Renaming a table or column without a migration.
- Removing `payment_events` or the signature check.
- Bringing the old payment gateway back.
- Putting a key in a file or a commit.
- Removing the `PHP_SAPI !== 'cli'` guard from `lib/daily.php`.
- Removing `lib/.htaccess`.
- Changing `$web` or the sample IDs.
- `git push` without the user's request.

---

## 9. Answer style

- Short and direct.
- Say what you changed and what you tested.
- If a test did not run, say so. Do not claim it.
- If you see an error, name the cause and fix it. Do not weaken a test.

---

## 10. Credits

- Project: Argneshin Team
- Maker: DevParsi
- Bot: RooRast Anonymous Chat
