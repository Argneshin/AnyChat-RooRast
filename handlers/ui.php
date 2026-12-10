<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * کیبوردها و متن‌های مشترک رابط کاربری.
 */
final class UI
{
    public static function t(string $key, array $user): string
    {
        return Lang::get($key, (string) ($user['lang'] ?? 'fa'));
    }

    public static function mainKeyboard(array $user): array
    {
        $rows = [
            [['text' => self::t('menu_link', $user)]],
            [['text' => self::t('menu_settings', $user)], ['text' => '💟 پیام به مخاطب خاص']],
            [['text' => 'منو به یه ناشناس وصل کن'], ['text' => '📨 نجوا']],
            [['text' => self::t('menu_chats', $user)]],
        ];
        if (H::isAdmin((int) $user['id'])) {
            $rows[] = [['text' => '🛡 پنل مدیریت']];
        }
        return ['keyboard' => $rows, 'resize_keyboard' => true];
    }

    public static function backKeyboard(array $user): array
    {
        return ['keyboard' => [[['text' => self::t('back', $user)]]], 'resize_keyboard' => true];
    }

    public static function settings(array $user): array
    {
        $t = fn(string $k) => self::t($k, $user);
        // Reflect aggregate state of delivery/ids/filter from the primary link.
        $primary = Db::one("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1", [(int) ($user['id'] ?? 0)]);
        $deliveryMode = (string) ($primary['delivery_mode'] ?? 'direct');
        $idsOn = (int) ($primary['seen_tick'] ?? 0);
        $filterOn = (int) ($primary['filter_on'] ?? 0);
        $deliveryLabel = '📥 نحوه دریافت پیام؟: ' . ($deliveryMode === 'button' ? 'با دکمه مشاهده' : 'مستقیم');
        return ['inline_keyboard' => [
            [['text' => '📨 تنظیمات مربوط به نجوا', 'callback_data' => 'cb:set:whisper_settings', 'style' => 'primary']],
            [['text' => '🎭 چت ناشناس و جنسیت', 'callback_data' => 'cb:set:gender', 'style' => 'primary']],
            [['text' => '🔗 مدیریت لینک‌های من', 'callback_data' => 'cb:set:links', 'style' => 'primary']],
            [['text' => '🚷 مدیریت بلاکی ها', 'callback_data' => 'cb:set:blocks', 'style' => 'primary']],
            [['text' => '📝 تنظیم متن خوش ‌آمدگویی', 'callback_data' => 'cb:set:welcome', 'style' => 'primary']],
            [['text' => '📈 آمار من', 'callback_data' => 'cb:set:stats', 'style' => 'primary']],
            [['text' => '📢 مدیریت کانال‌های من', 'callback_data' => 'cb:set:channels', 'style' => 'primary']],
            [['text' => $deliveryLabel, 'callback_data' => 'cb:set:delivery', 'style' => 'primary']],
            [['text' => '👤 نام نمایشی', 'callback_data' => 'cb:set:name', 'style' => 'primary']],
            [['text' => '🌐 زبان', 'callback_data' => 'cb:set:lang', 'style' => 'primary']],
            [['text' => '🚫 جلوگیری از پیام تکراری', 'callback_data' => 'cb:set:dup', 'style' => 'primary']],
            [['text' => 'خاموش کردن بات', 'callback_data' => 'cb:set:sleep', 'style' => 'primary']],
            [['text' => '🚫 فیلتر پیام های دریافتی ' . ($filterOn ? '🟢' : '🔴'), 'callback_data' => 'cb:set:filter', 'style' => 'primary']],
            [['text' => '👀 شناسه پیام‌ها ' . ($idsOn ? '🟢' : '🔴'), 'callback_data' => 'cb:set:ids', 'style' => 'primary']],
            [['text' => 'معافیت با استارز', 'callback_data' => 'cb:set:stars', 'style' => 'success']],
            [['text' => '✖️ بستن پنل', 'callback_data' => 'cb:set:close', 'style' => 'danger']],
        ]];
    }

    public static function settingsCategory(string $category, array $user): array
    {
        $t = fn(string $k) => self::t($k, $user);
        $rows = [];
        switch ($category) {
            case 'cat_account':
                $rows[] = [['text' => $t('set_name'), 'callback_data' => 'cb:set:name']];
                $rows[] = [['text' => '🌐 زبان', 'callback_data' => 'cb:set:lang']];
                $rows[] = [['text' => $t('set_stats'), 'callback_data' => 'cb:set:stats']];
                $rows[] = [['text' => '🏅 مدیریت پلاک‌ها', 'callback_data' => 'cb:set:plaques']];
                break;
            case 'cat_privacy':
                $rows[] = [['text' => '🙈 مخفی کردن نام ' . self::onOff((int) ($user['hide_name'] ?? 0)), 'callback_data' => 'cb:set:hide_name']];
                $rows[] = [['text' => $t('set_blocks'), 'callback_data' => 'cb:set:blocks']];
                break;
            case 'cat_messages':
                $rows[] = [['text' => $t('set_dup'), 'callback_data' => 'cb:set:dup']];
                $rows[] = [['text' => $t('set_delivery'), 'callback_data' => 'cb:set:delivery']];
                $rows[] = [['text' => $t('set_ids'), 'callback_data' => 'cb:set:ids']];
                $rows[] = [['text' => $t('set_filter'), 'callback_data' => 'cb:set:filter']];
                $rows[] = [['text' => '🏷 حالت تگ‌گذاری ' . self::onOff((int) ($user['tagging_on'] ?? 0)), 'callback_data' => 'cb:set:tagging']];
                break;
            case 'cat_links':
                $rows[] = [['text' => $t('set_links'), 'callback_data' => 'cb:set:links']];
                $rows[] = [['text' => $t('set_welcome'), 'callback_data' => 'cb:set:welcome']];
                $rows[] = [['text' => $t('set_sleep'), 'callback_data' => 'cb:set:sleep']];
                break;
            case 'cat_channels':
                $rows[] = [['text' => $t('set_channels'), 'callback_data' => 'cb:set:channels']];
                break;
            case 'cat_payments':
                $rows[] = [['text' => $t('set_stars'), 'callback_data' => 'cb:set:stars', 'style' => 'success']];
                break;
            case 'cat_security':
                break;
            case 'cat_other':
                $rows[] = [['text' => $t('set_close'), 'callback_data' => 'cb:set:close', 'style' => 'danger']];
                break;
        }
        $rows[] = [['text' => $t('set_back_settings'), 'callback_data' => 'cb:set:settings', 'style' => 'primary']];
        return ['inline_keyboard' => $rows];
    }

    public static function onOff(int $value): string
    {
        return $value ? '🟢' : '🔴';
    }

    public static function linkSettings(array $link, array $user): array
    {
        $t = fn(string $k) => self::t($k, $user);
        $id = (int) $link['id'];
        return ['inline_keyboard' => [
            [['text' => $t('link_title') . ' ' . self::onOff((int) $link['welcome_on']), 'callback_data' => "cb:link:welcome:$id"]],
            [['text' => '📡 وضعیت لینک ' . self::onOff((int) ($link['is_active'] ?? 1)), 'callback_data' => "cb:link:active:$id"]],
            [['text' => $t('link_seen') . ' ' . self::onOff((int) $link['seen_tick']), 'callback_data' => "cb:link:seen:$id"]],
            [['text' => $t('link_delivery') . ': ' . ((($link['delivery_mode'] ?? 'direct') === 'button') ? $t('delivery_button') : $t('delivery_direct')), 'callback_data' => "cb:link:delivery:$id"]],
            [['text' => $t('link_react') . ' ' . self::onOff((int) $link['reactions']), 'callback_data' => "cb:link:react:$id"]],
            [['text' => $t('link_safe') . ' ' . self::onOff((int) $link['safe_mode']), 'callback_data' => "cb:link:safe:$id"]],
            [['text' => $t('link_sleep') . ' ' . self::onOff((int) $link['sleep_on']), 'callback_data' => "cb:link:sleep:$id"]],
            [['text' => $t('link_filter') . ' ' . self::onOff((int) $link['filter_on']), 'callback_data' => "cb:link:filter:$id"]],
            [['text' => $t('link_spam') . ' ' . self::onOff((int) $link['spam_on']), 'callback_data' => "cb:link:spam:$id"]],
            [['text' => $t('link_admins'), 'callback_data' => "cb:link:admins:$id"]],
            [['text' => $t('link_delete'), 'callback_data' => "cb:link:del:$id", 'style' => 'danger']],
            [['text' => $t('back'), 'callback_data' => 'cb:set:links', 'style' => 'primary']],
        ]];
    }

    public static function messageActions(int $msgId, array $user, bool $withResend = false): array
    {
        $t = fn(string $k) => self::t($k, $user);
        $rows = [
            [['text' => $t('reply'), 'callback_data' => "cb:msg:reply:$msgId", 'style' => 'primary'], ['text' => $t('block'), 'callback_data' => "cb:msg:block:$msgId", 'style' => 'danger']],
            [['text' => '👍', 'callback_data' => "cb:react:$msgId:👍"], ['text' => '👎', 'callback_data' => "cb:react:$msgId:👎"], ['text' => '❤️', 'callback_data' => "cb:react:$msgId:❤️"]],
            [['text' => $t('report'), 'callback_data' => "cb:msg:report:$msgId", 'style' => 'danger']],
        ];
        if ($withResend) {
            $rows[] = [['text' => $t('resend'), 'callback_data' => "cb:msg:resend:$msgId", 'style' => 'primary']];
        }
        return ['inline_keyboard' => $rows];
    }

    public static function linkLine(array $link, string $botUsername): string
    {
        $slug = (string) $link['slug'];
        $title = $link['title'] !== null && $link['title'] !== '' ? (string) $link['title'] : $slug;
        return '🔗 <b>' . H::e($title) . '</b>' . "\n" . 'https://t.me/' . H::e($botUsername) . '?start=' . H::e($slug);
    }

    public static function profile(array $user): string
    {
        if ((int) ($user['hide_name'] ?? 0) === 1) {
            $name = 'ناشناس';
        } else {
            $name = $user['display_name'] ?: ($user['username'] ?: $user['uid']);
        }
        $lines = [
            '👤 <b>' . H::e($name) . '</b>',
            '🆔 UID: <code>' . H::e($user['uid']) . '</code>',
        ];
        if (!empty($user['username'])) {
            $lines[] = '🔗 @' . H::e($user['username']);
        }
        if (!empty($user['stars_until']) && (int) $user['stars_until'] > time()) {
            $lines[] = '🌟 معافیت فعال تا ' . date('Y-m-d', (int) $user['stars_until']);
        }
        return implode("\n", $lines);
    }
}
