<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * متن‌های دوزبانه. کلید مشترک، مقدار فارسی و انگلیسی.
 */
final class Lang
{
    private static array $dict = [
        'bot_name'        => ['راست‌چت | RastChat', 'RastChat | راست‌چت'],
        'welcome'         => ["سلام 👋\nبه راست‌چت خوش آمدی.\nاینجا می‌توانی حرف دلت را بی‌نام بگویی و بی‌نام بشنوی.", "Hi 👋\nWelcome to RastChat.\nHere you can speak freely and listen kindly, without a name."],
        'menu_link'       => ['🔗 دریافت لینک ناشناس من', '🔗 My anonymous link'],
        'menu_special'    => ['💌 پیام به مخاطب خاص', '💌 Message a special contact'],
        'menu_whisper'    => ['📥 نجوا', '📥 Whisper'],
        'menu_chats'      => ['💬 گفتگوهای من', '💬 My chats'],
        'menu_settings'   => ['⚙️ تنظیمات', '⚙️ Settings'],
        'menu_connect'    => ['🔗 منو به یه ناشناس وصل کن', '🔗 Connect me to someone'],
        'menu_shortcuts'  => ['🛠 لینک‌های میان‌بر', '🛠 Shortcuts'],
        'settings_title'  => ['⚙️ تنظیمات', '⚙️ Settings'],
        'set_whisper'     => ['📥 تنظیمات مربوط به نجوا', '📥 Whisper settings'],
        'set_gender'      => ['🎭 چت ناشناس و جنسیت', '🎭 Anonymous chat and gender'],
        'set_links'       => ['🔗 مدیریت لینک‌های من', '🔗 Manage my links'],
        'set_name'        => ['👤 نام نمایشی', '👤 Display name'],
        'set_dup'         => ['🚫 جلوگیری از پیام تکراری', '🚫 Block duplicate messages'],
        'set_welcome'     => ['📝 تنظیم متن خوش‌آمدگویی', '📝 Welcome text'],
        'set_blocks'      => ['🚫 مدیریت بلاکی‌ها', '🚫 Manage blocks'],
        'set_stats'       => ['📈 آمار من', '📈 My stats'],
        'set_channels'    => ['📢 مدیریت کانال‌های من', '📢 Manage my channels'],
        'set_delivery'    => ['📩 نحوه دریافت پیام؟', '📩 How to receive messages?'],
        'set_ids'         => ['👀 شناسه پیام‌ها', '👀 Message IDs'],
        'set_filter'      => ['🚫 فیلتر پیام‌های درید', '🚫 Advanced message filter'],
        'set_stars'       => ['🌟 معافیت با استارز', '🌟 Stars exemption'],
        'set_sleep'       => ['🌙 خاموش کردن بات (حالت خواب)', '🌙 Sleep mode'],
        'set_close'       => ['❌ بستن پنل', '❌ Close panel'],
        'back'            => ['🔙 برگشت', '🔙 Back'],
        'on'              => ['🟢 روشن', '🟢 On'],
        'off'             => ['🔴 خاموش', '🔴 Off'],
        'saved'           => ['✅ ذخیره شد.', '✅ Saved.'],
        'invalid'         => ['⚠️ مقدار نامعتبر است.', '⚠️ Invalid value.'],
        'cancel'          => ['لغو شد.', 'Cancelled.'],
        'send_text'       => ['✍️ متن پیام را بفرست.', '✍️ Send the message text.'],
        'link_created'    => ['✅ لینک ساخته شد.', '✅ Link created.'],
        'link_deleted'    => ['🗑 لینک حذف شد.', '🗑 Link deleted.'],
        'blocked'         => ['⛔️ بلاک شد.', '⛔️ Blocked.'],
        'unblocked'       => ['✅ آنبلاک شد.', '✅ Unblocked.'],
        'reported'        => ['✅ گزارش ثبت شد. تیم ما بررسی می‌کند.', '✅ Report saved. Our team will review it.'],
        'spam_wait'       => ['⏳ کمی آرام‌تر. چند لحظه بعد دوباره تلاش کن.', '⏳ Slow down. Try again in a moment.'],
        'sleeping'        => ['🌙 این لینک در حالت خواب است.', '🌙 This link is in sleep mode.'],
        'no_self'         => ['نمی‌توانی به خودت پیام بدهی.', 'You cannot message yourself.'],
        'not_found'       => ['پیدا نشد.', 'Not found.'],
        'admin_only'      => ['⛔️ دسترسی نداری.', '⛔️ No access.'],
        'stats_title'     => ['📈 آمار من', '📈 My stats'],
        'blocks_empty'    => ['✅ لیست بلاک خالی است.', '✅ Your block list is empty.'],
        'unblock_all'     => ['✅ همه آنبلاک شدند.', '✅ All unblocked.'],
        'channels_empty'  => ['هیچ کانالی ثبت نشده.', 'No channel saved.'],
        'add_channel'     => ['➕ افزودن کانال', '➕ Add channel'],
        'add_link'        => ['➕ افزودن لینک دلخواه', '➕ Add custom link'],
        'link_title'      => ['📝 تنظیم متن خوش‌آمد', '📝 Welcome text'],
        'link_seen'       => ['👁 نمایش منبع پیام', '👁 Show message source'],
        'link_admins'     => ['👥 مدیریت ادمین‌ها', '👥 Manage admins'],
        'link_delete'     => ['🗑 حذف لینک', '🗑 Delete link'],
        'link_safe'       => ['🔒 حالت امن', '🔒 Safe mode'],
        'link_react'      => ['👍 ری‌اکشن‌ها', '👍 Reactions'],
        'link_sleep'      => ['🌙 حالت خواب', '🌙 Sleep mode'],
        'link_filter'     => ['🚫 فیلتر پیشرفته', '🚫 Advanced filter'],
        'link_spam'       => ['🛡 ضد اسپم', '🛡 Anti-spam'],
        'link_delivery'   => ['📩 نحوه دریافت', '📩 Delivery'],
        'delivery_direct' => ['مستقیم', 'Direct'],
        'delivery_button' => ['با دکمه مشاهده', 'With view button'],
        'reply'           => ['↩️ پاسخ', '↩️ Reply'],
        'resend'          => ['🔄 ارسال پیام دوباره', '🔄 Send again'],
        'block'           => ['⛔️ بلاک', '⛔️ Block'],
        'report'          => ['🚩 گزارش', '🚩 Report'],
        'seen_tick'       => ['👀 پیامت را دیدم', '👀 I saw your message'],
        'whisper_prompt'  => ['📥 نجوا: پیامت را بنویس. بی‌نام به یک نفر تصادفی می‌رسد.', '📥 Whisper: write your message. It goes to a random person, anonymously.'],
        'whisper_sent'    => ['✅ نجوای تو ارسال شد.', '✅ Your whisper was sent.'],
        'connect_prompt'  => ['🔗 آیدی عددی یا یوزرنیم طرف مقابل را بفرست.', '🔗 Send the numeric ID or username of the person.'],
        'chats_empty'     => ['💬 هنوز گفتگویی نداری.', '💬 No chat yet.'],
        'name_prompt'     => ['👤 نام نمایشی جدید را بفرست (۲ تا ۳۲ کاراکتر).', '👤 Send a new display name (2 to 32 characters).'],
        'username_prompt' => ['🔗 نام کاربری داخلی را بفرست (۴ تا ۳۲ کاراکتر، حروف/عدد/underscore).', '🔗 Send the internal username (4 to 32 chars, letters/numbers/underscore).'],
        'slug_prompt'     => ['🔗 اسم لینک را بفرست (حداقل ۴ کاراکتر).', '🔗 Send the link name (at least 4 characters).'],
        'welcome_prompt'  => ['📝 متن خوش‌آمد را بفرست. برای غیرفعال کردن، «-» بفرست.', '📝 Send the welcome text. Send "-" to turn it off.'],
        'sleep_prompt'    => ['🌙 متن حالت خواب را بفرست.', '🌙 Send the sleep mode text.'],
        'channel_prompt'  => ['📢 آیدی عددی کانال را بفرست (ربات باید ادمین باشد).', '📢 Send the channel numeric ID (the bot must be an admin).'],
        'admin_prompt'    => ['👥 آیدی عددی ادمین جدید را بفرست.', '👥 Send the numeric ID of the new admin.'],
        'report_prompt'   => ['🚩 دلیل گزارش را بنویس.', '🚩 Write the reason for the report.'],
        'done'            => ['✅ انجام شد.', '✅ Done.'],
        'sleep_on'        => ['🌙 حالت خواب روشن شد.', '🌙 Sleep mode is on.'],
        'sleep_off'       => ['☀️ حالت خواب خاموش شد.', '☀️ Sleep mode is off.'],
        'stars_need'      => ['🌟 برای معافیت، بسته استارز را بخر.', '🌟 Buy the Stars pack to get the exemption.'],
        'stars_ok'        => ['🌟 معافیت فعال شد.', '🌟 Exemption is active.'],
        'filter_on'       => ['🚫 فیلتر پیشرفته روشن است.', '🚫 Advanced filter is on.'],
        'dup_on'          => ['🚫 جلوگیری از پیام تکراری روشن است.', '🚫 Duplicate blocking is on.'],
        'ids_on'          => ['👀 شناسه پیام‌ها روشن است.', '👀 Message IDs are on.'],
        'gender_title'    => ['🎭 چت ناشناس و جنسیت', '🎭 Anonymous chat and gender'],
        'gender_hint'     => ['جنسیت فقط برای نمایش اختیاری است و هیچ‌وقت به گیرنده نشان داده نمی‌شود.', 'Gender is optional and is never shown to the receiver.'],
        'shortcuts_title' => ['🛠 لینک‌های میان‌بر', '🛠 Shortcuts'],
        'shortcuts_hint'  => ['میان‌برهای مفید تیم ارگنشین.', 'Useful shortcuts from the Argneshin team.'],
    ];

    public static function get(string $key, string $lang = 'fa'): string
    {
        $row = self::$dict[$key] ?? null;
        if ($row === null) {
            return $key;
        }
        return $lang === 'en' ? $row[1] : $row[0];
    }

    public static function all(string $lang = 'fa'): array
    {
        $out = [];
        foreach (self::$dict as $k => $v) {
            $out[$k] = $lang === 'en' ? $v[1] : $v[0];
        }
        return $out;
    }
}
