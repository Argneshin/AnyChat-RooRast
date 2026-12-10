# Menu Parity Checklist: RastChat vs Safe Chat

Scope: every user-facing menu / inline keyboard in RastChat (from code) compared with Safe Chat (`@safeCht_bot`). Safe Chat labels come only from what could be inferred from code/comments; items that could not be inferred are marked **NEEDS SCREENSHOT**.

Legend:
- ✅ Match (label and order appear aligned)
- ⚠️ Possibly differs (label/order needs verify)
- ❌ Missing in RastChat
- ➕ RastChat-only (not seen in Safe Chat reference)
- 📸 NEEDS SCREENSHOT (cannot infer from code)

---

## 1. Main keyboard (reply keyboard)

Source: `handlers/ui.php` → `UI::mainKeyboard()`; handler: `handlers/menu.php` → `menu_handle_text()`.

| # | RastChat button | Safe Chat (inferred) | Status |
|---|-----------------|----------------------|--------|
| 1 | 🔗 دریافت لینک ناشناس من (`menu_link`) | 🔗 دریافت لینک ناشناس من | ✅ |
| 2 | ⚙️ تنظیمات (`menu_settings`) | ⚙️ تنظیمات | ✅ |
| 3 | 💟 پیام به مخاطب خاص | 💟 پیام به مخاطب خاص | ✅ |
| 4 | منو به یه ناشناس وصل کن | منو به یه ناشناس وصل کن | ✅ |
| 5 | 📨 نجوا | 📨 نجوا | ✅ |
| 6 | 💬 گفتگوهای من (`menu_chats`) | 💬 گفتگوهای من | ✅ |
| 7 | 🛡 پنل مدیریت (admin only) | (admin entry) | 📸 NEEDS SCREENSHOT |

Orphaned handlers in `menu_handle_text()` (buttons not present in `mainKeyboard()`): 🛠 لینک‌های میان‌بر (`menu_shortcuts`), 📖 راهنما (`menu_help`), 🆘 پشتیبانی (`menu_support`). Status: ➕ RastChat-only / possibly removed in Safe Chat — **NEEDS SCREENSHOT** of Safe Chat main menu to confirm whether these exist.

---

## 2. Settings menu (inline keyboard)

Source: `handlers/ui.php` → `UI::settings()` (flat 16-row list).

| # | RastChat button | callback | Safe Chat (inferred) | Status |
|---|-----------------|----------|----------------------|--------|
| 1 | 📨 تنظیمات مربوط به نجوا | `cb:set:whisper_settings` | 📸 | NEEDS SCREENSHOT |
| 2 | 🎭 چت ناشناس و جنسیت | `cb:set:gender` | 📸 | NEEDS SCREENSHOT |
| 3 | 🔗 مدیریت لینک‌های من | `cb:set:links` | 📸 | NEEDS SCREENSHOT |
| 4 | 🚷 مدیریت بلاکی ها | `cb:set:blocks` | 📸 | NEEDS SCREENSHOT |
| 5 | 📝 تنظیم متن خوش ‌آمدگویی | `cb:set:welcome` | 📸 | NEEDS SCREENSHOT |
| 6 | 📈 آمار من | `cb:set:stats` | 📸 | NEEDS SCREENSHOT |
| 7 | 📢 مدیریت کانال‌های من | `cb:set:channels` | 📸 | NEEDS SCREENSHOT |
| 8 | 📥 نحوه دریافت پیام؟ | `cb:set:delivery` | 📸 | NEEDS SCREENSHOT |
| 9 | 👤 نام نمایشی | `cb:set:name` | 📸 | NEEDS SCREENSHOT |
| 10 | 🌐 زبان | `cb:set:lang` | 📸 | NEEDS SCREENSHOT |
| 11 | 🚫 جلوگیری از پیام تکراری | `cb:set:dup` | 📸 | NEEDS SCREENSHOT |
| 12 | خاموش کردن بات | `cb:set:sleep` | 📸 | NEEDS SCREENSHOT |
| 13 | 🚫 فیلتر پیام های دریافتی | `cb:set:filter` | 📸 | NEEDS SCREENSHOT |
| 14 | 👀 شناسه پیام‌ها | `cb:set:ids` | 📸 | NEEDS SCREENSHOT |
| 15 | معافیت با استارز | `cb:set:stars` | 📸 | NEEDS SCREENSHOT |
| 16 | ✖️ بستن پنل | `cb:set:close` | 📸 | NEEDS SCREENSHOT |

Note: Historical summary said Safe Chat settings has 15 items. RastChat flat list has 16 (incl. close). Need verify whether Safe Chat counts "بستن پنل" as an item or has 15 + close. **NEEDS SCREENSHOT** of full Safe Chat settings screen.

Also `UI::settingsCategory()` (categorized view) exists but is unused by `settings()` — legacy. Status: ➕ RastChat-only leftover.

---

## 3. Gender / stranger visibility sub-menu

Source: `handlers/settings.php` → case `gender`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 👨 مرد | `cb:set:gender:male` |
| 2 | 👩 زن | `cb:set:gender:female` |
| 3 | ❓ نامشخص | `cb:set:gender:unknown` |
| 4 | 🟢/🔴 قابل پیدا شدن | `cb:set:stranger_visible` |
| 5 | 🔙 بازگشت به تنظیمات | `cb:set:settings` |

Safe Chat equivalent: 📸 NEEDS SCREENSHOT (stranger matching path "تنظیمات ← چت ناشناس").

---

## 4. Language selection

Source: `handlers/menu.php` → `menu_handle_start()`; `handlers/settings.php` → case `lang`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 🇮🇷 فارسی | `cb:lang:fa` |
| 2 | 🇬🇧 English | `cb:lang:en` |

Safe Chat: 📸 NEEDS SCREENSHOT (first /start language selection).

---

## 5. Link list

Source: `handlers/menu.php` → `menu_send_link()`; `handlers/links.php` → `links_list()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| per link | link title/slug | `cb:link:open:{id}` |
| + | ➕ افزودن لینک دلخواه (`add_link`) | `cb:link:new` |
| back | 🔙 back (`back`) | `cb:set:close` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 6. Link settings

Source: `handlers/ui.php` → `UI::linkSettings()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 📝 تنظیم متن خوش‌آمد (+ on/off) | `cb:link:welcome:{id}` |
| 2 | 📡 وضعیت لینک (+ on/off) | `cb:link:active:{id}` |
| 3 | 👁 نمایش منبع پیام (+ on/off) | `cb:link:seen:{id}` |
| 4 | 📩 نحوه دریافت (: direct/button) | `cb:link:delivery:{id}` |
| 5 | 👍 ری‌اکشن‌ها (+ on/off) | `cb:link:react:{id}` |
| 6 | 🔒 حالت امن (+ on/off) | `cb:link:safe:{id}` |
| 7 | 🌙 حالت خواب (+ on/off) | `cb:link:sleep:{id}` |
| 8 | 🚫 فیلتر پیشرفته (+ on/off) | `cb:link:filter:{id}` |
| 9 | 🛡 ضد اسپم (+ on/off) | `cb:link:spam:{id}` |
| 10 | 👥 مدیریت ادمین‌ها | `cb:link:admins:{id}` |
| 11 | 🗑 حذف لینک | `cb:link:del:{id}` |
| 12 | 🔙 back | `cb:set:links` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 7. Message actions (received message)

Source: `handlers/ui.php` → `UI::messageActions()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | ↩️ پاسخ | `cb:msg:reply:{msgId}` |
| 2 | ⛔️ بلاک | `cb:msg:block:{msgId}` |
| 3 | 👍 | `cb:react:{msgId}:👍` |
| 4 | 👎 | `cb:react:{msgId}:👎` |
| 5 | ❤️ | `cb:react:{msgId}:❤️` |
| 6 | 🚩 گزارش | `cb:msg:report:{msgId}` |
| 7 (optional) | 🔄 ارسال پیام دوباره | `cb:msg:resend:{msgId}` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 8. Blocks list

Source: `handlers/settings.php` → `blocks_show()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | ✅ آنبلاک کردن همه | `cb:blocks:clear` |
| 2 | 🔙 back | `cb:set:close` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 9. Channels list

Source: `handlers/settings.php` → `channels_show()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | ➕ افزودن کانال (`add_channel`) | `cb:channel:add` |
| 2 | 🔙 back | `cb:set:close` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 10. Sleep mode menu

Source: `handlers/settings.php` → `sleep_show()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 🔴/🟢 خاموش/روشن کن | `cb:link:sleep:{id}` |
| 2 | ✏️ تنظیم متن | `cb:link:sleeptext:{id}` |
| 3 | 🔙 back | `cb:set:close` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 11. Plaques list

Source: `handlers/settings.php` → `plaques_show()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 🔙 back | `cb:set:close` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 12. Stranger matching

Source: `handlers/menu.php` → `stranger_matching_start()`; state `stranger_chat`/`stranger_waiting`.

| # | RastChat button | notes |
|---|-----------------|-------|
| waiting | 🔙 back (`backKeyboard`) | |
| in chat | پایان | plain text (keyboard) |

Safe Chat: 📸 NEEDS SCREENSHOT (stranger chat screen, end button, waiting screen).

---

## 13. Whisper (نجوا)

Source: `handlers/messages.php` → `whisper_start()`; state `whisper_lookup`/`whisper_send`.

| # | RastChat button | notes |
|---|-----------------|-------|
| lookup | 🔙 back (`backKeyboard`) | |
| send | 🔙 back (`backKeyboard`) | |

Safe Chat supports inline mode for whisper — not implemented in RastChat. **NEEDS SCREENSHOT** of whisper flow.

---

## 14. Message to specific contact (💟)

Source: `handlers/messages.php` → `msg_to_specific()`; states `send_to_user_lookup`/`send_to_user`.

| # | RastChat button | notes |
|---|-----------------|-------|
| lookup | 🔙 back (`backKeyboard`) | |
| send | 🔙 back (`backKeyboard`) | |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 15. Sponsor / channel verification (on /start)

Source: `handlers/menu.php` → `menu_handle_start()`.

| # | RastChat button | notes |
|---|-----------------|-------|
| 1 | 📢 عضویت در کانال اسپانسر (url) | opens channel |
| 2 | ✅ عضو شدم | `cb:sponsor:verify` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 16. Admin panel

Source: `handlers/admin.php` → `admin_panel()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 👥 کاربران | `cb:admin:users` |
| 2 | 🚩 گزارش‌ها | `cb:admin:reports` |
| 3 | 📢 همگانی | `cb:admin:broadcast` |
| 4 | 📊 لاگ‌ها | `cb:admin:logs` |
| 5 | 👤 مدیریت کاربر | `cb:admin:manage_user` |
| 6 | 📢 اسپانسر/تبلیغات | `cb:admin:sponsor` |
| 7 | ⚙️ تنظیمات | `cb:admin:settings` |

Safe Chat admin (if any): 📸 NEEDS SCREENSHOT.

---

## 17. Admin sponsor settings

Source: `handlers/admin.php` → `admin_sponsor_show()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 📢 تنظیم کانال اسپانسر | `cb:admin:sponsor_channel` |
| 2 | 📝 تنظیم متن تبلیغ | `cb:admin:sponsor_adtext` |
| 3 | 🔗 تنظیم لینک تبلیغ | `cb:admin:sponsor_adlink` |
| 4 | 🔙 پنل مدیریت | `cb:admin:panel` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## 18. Admin user manage

Source: `handlers/admin.php` → `admin_show_user_manage()`.

| # | RastChat button | callback |
|---|-----------------|----------|
| 1 | 📊 تغییر سطح | `cb:admin:level:{id}` |
| 2 | 🏅 اعطای پلاک | `cb:admin:plaque:{id}` |
| 3 | 🔙 بازگشت به پنل | `cb:admin:panel` |

Safe Chat: 📸 NEEDS SCREENSHOT.

---

## Summary of inferred matches

- Main keyboard: ✅ matches Safe Chat (6 items + admin row).
- Settings: ⚠️ RastChat has 16 flat items (incl. close); Safe Chat reported as 15 — verify count/order.
- All other menus: 📸 cannot infer from code; screenshots requested.

## Screenshots requested

Please provide screenshots (or screen recordings) of the following Safe Chat (`@safeCht_bot`) screens so I can compare labels and order exactly:

1. Main menu (reply keyboard) — to confirm orphaned items (shortcuts/help/support).
2. Settings menu (full list) — to verify 15 vs 16 items and exact labels/order.
3. Gender / stranger matching sub-menu.
4. Language selection on first /start.
5. Link list screen.
6. Link settings screen.
7. Received-message action buttons.
8. Blocks list.
9. Channels list.
10. Sleep mode menu.
11. Plaques list.
12. Stranger matching (waiting + in-chat) screens.
13. Whisper (نجوا) flow.
14. Message-to-specific-contact flow.
15. Sponsor/channel verification prompt.
16. Admin panel (if applicable).
17. Admin sponsor settings.
18. Admin user manage screen.
