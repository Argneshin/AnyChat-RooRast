<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

function links_list(array $user): void
{
    $chatId = (int) $user['id'];
    $rows = Db::all("SELECT * FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC", [$chatId]);
    $kb = ['inline_keyboard' => []];
    foreach ($rows as $r) {
        $kb['inline_keyboard'][] = [[
            'text' => (string) ($r['title'] ?: $r['slug']),
            'callback_data' => 'cb:link:open:' . (int) $r['id'],
            'style' => 'primary',
        ]];
    }
    $kb['inline_keyboard'][] = [['text' => UI::t('add_link', $user), 'callback_data' => 'cb:link:new', 'style' => 'success']];
    $kb['inline_keyboard'][] = [['text' => UI::t('back', $user), 'callback_data' => 'cb:set:close', 'style' => 'primary']];
    Telegram::send($chatId, '🔗 لینک‌های من:', [
        'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
    ]);
}

function links_open(array $user, int $linkId): void
{
    $chatId = (int) $user['id'];
    $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [$linkId, $chatId]);
    if (!$link) {
        Telegram::send($chatId, UI::t('not_found', $user));
        return;
    }
    $bot = (string) (H::$cfg['bot']['username'] ?? '');
    $text = UI::linkLine($link, $bot) . "\n\n" . '⚙️ تنظیمات این لینک:';
    Telegram::send($chatId, $text, [
        'reply_markup' => json_encode(UI::linkSettings($link, $user), JSON_UNESCAPED_UNICODE),
    ]);
}

function links_new_start(array $user): void
{
    $chatId = (int) $user['id'];
    Db::run("UPDATE {p}users SET state = 'link_new_slug', state_data = NULL WHERE id = ?", [$chatId]);
    Telegram::send($chatId, UI::t('slug_prompt', $user), [
        'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
}

function links_handle_state(array $user, string $state, string $text): bool
{
    $chatId = (int) $user['id'];
    if ($state === 'link_new_slug') {
        $slug = trim($text);
        if (!H::validSlug($slug)) {
            Telegram::send($chatId, UI::t('invalid', $user));
            return true;
        }
        $taken = Db::one("SELECT id FROM {p}links WHERE slug = ? LIMIT 1", [$slug]);
        if ($taken) {
            Telegram::send($chatId, '⚠️ این اسم گرفته شده است.');
            return true;
        }
        $now = time();
        // Inherit global delivery/ids/filter preferences from the primary link.
        $primary = Db::one("SELECT delivery_mode, seen_tick, filter_on FROM {p}links WHERE user_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1", [$chatId]);
        $deliveryMode = (string) ($primary['delivery_mode'] ?? 'direct');
        $seenTick = (int) ($primary['seen_tick'] ?? 1);
        $filterOn = (int) ($primary['filter_on'] ?? 0);
        $id = Db::insert(
            "INSERT INTO {p}links (user_id, slug, delivery_mode, seen_tick, filter_on, created_at) VALUES (?, ?, ?, ?, ?, ?)",
            [$chatId, $slug, $deliveryMode, $seenTick, $filterOn, $now]
        );
        Audit::log($chatId, 'link_create', 'link', $id, 'success', '', ['slug' => $slug]);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, UI::t('link_created', $user), [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        links_open($user, $id);
        return true;
    }
    if (strpos($state, 'link_welcome:') === 0) {
        $linkId = (int) substr($state, strlen('link_welcome:'));
        $text = trim($text);
        if ($text === '-') {
            Db::run("UPDATE {p}links SET welcome_on = 0, welcome_text = NULL WHERE id = ? AND user_id = ?", [$linkId, $chatId]);
        } else {
            Db::run("UPDATE {p}links SET welcome_on = 1, welcome_text = ? WHERE id = ? AND user_id = ?", [mb_substr($text, 0, 2000), $linkId, $chatId]);
        }
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, UI::t('saved', $user), [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? LIMIT 1", [$linkId]);
        if ($link) {
            links_open($user, $linkId);
        }
        return true;
    }
    if (strpos($state, 'link_sleeptext:') === 0) {
        $linkId = (int) substr($state, strlen('link_sleeptext:'));
        Db::run("UPDATE {p}links SET sleep_text = ? WHERE id = ? AND user_id = ?", [mb_substr(trim($text), 0, 500), $linkId, $chatId]);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, UI::t('saved', $user));
        return true;
    }
    if (strpos($state, 'link_addadmin:') === 0) {
        $linkId = (int) substr($state, strlen('link_addadmin:'));
        $target = trim(ltrim($text, '@'));
        $other = null;
        if (preg_match('/^\d+$/', $target)) {
            $other = Db::one("SELECT id FROM {p}users WHERE id = ? LIMIT 1", [(int) $target]);
        } else {
            $other = Db::one("SELECT id FROM {p}users WHERE username = ? LIMIT 1", [$target]);
        }
        if (!$other) {
            Telegram::send($chatId, UI::t('not_found', $user));
            return true;
        }
        Db::run("INSERT IGNORE INTO {p}link_admins (link_id, user_id, created_at) VALUES (?, ?, ?)", [$linkId, (int) $other['id'], time()]);
        Audit::log($chatId, 'link_admin_add', 'link', $linkId, 'success', '', ['admin_id' => (int) $other['id']]);
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        Telegram::send($chatId, UI::t('saved', $user));
        return true;
    }
    return false;
}

function links_handle_callback(array $user, string $action, string $arg): void
{
    $chatId = (int) $user['id'];
    if ($action === 'open') {
        links_open($user, (int) $arg);
        return;
    }
    if ($action === 'new') {
        links_new_start($user);
        return;
    }
    if ($action === 'welcome') {
        $linkId = (int) $arg;
        Db::run("UPDATE {p}users SET state = ?, state_data = ? WHERE id = ?", ['link_welcome:' . $linkId, (string) $linkId, $chatId]);
        Telegram::send($chatId, UI::t('welcome_prompt', $user), [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        return;
    }
    if ($action === 'seen') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            $new = ((int) $link['seen_tick'] === 1) ? 0 : 1;
            Db::run("UPDATE {p}links SET seen_tick = ? WHERE id = ?", [$new, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'delivery') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            $new = (($link['delivery_mode'] ?? 'direct') === 'direct') ? 'button' : 'direct';
            Db::run("UPDATE {p}links SET delivery_mode = ? WHERE id = ?", [$new, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'react') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            Db::run("UPDATE {p}links SET reactions = ? WHERE id = ?", [((int) $link['reactions'] === 1) ? 0 : 1, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'safe') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            Db::run("UPDATE {p}links SET safe_mode = ? WHERE id = ?", [((int) $link['safe_mode'] === 1) ? 0 : 1, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'sleep') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            Db::run("UPDATE {p}links SET sleep_on = ? WHERE id = ?", [((int) $link['sleep_on'] === 1) ? 0 : 1, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'sleeptext') {
        $linkId = (int) $arg;
        Db::run("UPDATE {p}users SET state = ?, state_data = ? WHERE id = ?", ['link_sleeptext:' . $linkId, (string) $linkId, $chatId]);
        Telegram::send($chatId, UI::t('sleep_prompt', $user), [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        return;
    }
    if ($action === 'filter') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            Db::run("UPDATE {p}links SET filter_on = ? WHERE id = ?", [((int) $link['filter_on'] === 1) ? 0 : 1, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'active') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            $new = ((int) ($link['is_active'] ?? 1) === 1) ? 0 : 1;
            Db::run("UPDATE {p}links SET is_active = ? WHERE id = ?", [$new, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'spam') {
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [(int) $arg, $chatId]);
        if ($link) {
            Db::run("UPDATE {p}links SET spam_on = ? WHERE id = ?", [((int) $link['spam_on'] === 1) ? 0 : 1, (int) $arg]);
            Telegram::answer('', UI::t('saved', $user));
            links_open($user, (int) $arg);
        }
        return;
    }
    if ($action === 'admins') {
        $linkId = (int) $arg;
        Db::run("UPDATE {p}users SET state = ?, state_data = ? WHERE id = ?", ['link_addadmin:' . $linkId, (string) $linkId, $chatId]);
        Telegram::send($chatId, UI::t('admin_prompt', $user), [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        return;
    }
    if ($action === 'del') {
        $linkId = (int) $arg;
        $link = Db::one("SELECT * FROM {p}links WHERE id = ? AND user_id = ? LIMIT 1", [$linkId, $chatId]);
        if (!$link) {
            Telegram::answer('', UI::t('not_found', $user), true);
            return;
        }
        if ((int) $link['is_primary'] === 1) {
            Telegram::answer('', '⚠️ لینک اصلی قابل حذف نیست.', true);
            return;
        }
        Db::run("DELETE FROM {p}links WHERE id = ? AND user_id = ?", [$linkId, $chatId]);
        Db::run("DELETE FROM {p}link_admins WHERE link_id = ?", [$linkId]);
        Audit::log($chatId, 'link_delete', 'link', $linkId, 'success', '', ['slug' => $link['slug'] ?? '']);
        Telegram::answer('', UI::t('link_deleted', $user));
        links_list($user);
        return;
    }
}
