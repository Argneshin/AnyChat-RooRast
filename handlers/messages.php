<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * دریافت پیام از کاربر: متن، مدیا، state، ارسال به لینک.
 */

function msg_handle_update(array $user, array $message): void
{
    $chatId = (int) $user['id'];
    $text = trim((string) ($message['text'] ?? ''));
    $state = (string) ($user['state'] ?? '');
    $stateData = (string) ($user['state_data'] ?? '');

    // مدیا
    $media = msg_extract_media($message);

    // state فعال
    if ($state !== '' && $state !== 'none') {
        if ($text === UI::t('back', $user)) {
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            menu_send_main($chatId, $user);
            return;
        }
        // state های متنی
        if (settings_handle_state($user, $state, $text)) {
            return;
        }
        if (links_handle_state($user, $state, $text)) {
            return;
        }
        if (admin_handle_state($user, $state, $text)) {
            return;
        }
        // ارسال به لینک
        if ($state === 'send_to_link') {
            msg_send_to_link($user, $stateData, $text, $media);
            return;
        }
        // پاسخ
        if (strpos($state, 'reply_to:') === 0) {
            $msgId = (int) substr($state, strlen('reply_to:'));
            msg_reply($user, $msgId, $text);
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            return;
        }
    }

    // منوی متنی
    if ($text !== '' && menu_handle_text($user, $text)) {
        return;
    }

    // ارسال به لینک در حال انتظار
    if ($state === 'send_to_link') {
        msg_send_to_link($user, $stateData, $text, $media);
        return;
    }

    // دریافت پیام بدون state
    if ($text !== '' || $media) {
        // اگر کاربر لینکی باز کرده بود، ادامه ندارد؛ پیام عمومی
        Telegram::send($chatId, '💡 لطفاً یکی از گزینه‌های منوی اصلی را انتخاب کنید.', [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
    }
}

function msg_extract_media(array $message): ?array
{
    if (!empty($message['photo'])) {
        $last = end($message['photo']);
        return ['type' => 'photo', 'file_id' => (string) $last['file_id']];
    }
    if (!empty($message['video'])) {
        return ['type' => 'video', 'file_id' => (string) $message['video']['file_id']];
    }
    if (!empty($message['document'])) {
        return ['type' => 'document', 'file_id' => (string) $message['document']['file_id']];
    }
    if (!empty($message['voice'])) {
        return ['type' => 'voice', 'file_id' => (string) $message['voice']['file_id']];
    }
    if (!empty($message['audio'])) {
        return ['type' => 'audio', 'file_id' => (string) $message['audio']['file_id']];
    }
    if (!empty($message['sticker'])) {
        return ['type' => 'sticker', 'file_id' => (string) $message['sticker']['file_id']];
    }
    if (!empty($message['animation'])) {
        return ['type' => 'animation', 'file_id' => (string) $message['animation']['file_id']];
    }
    return null;
}

function msg_send_to_link(array $user, string $linkId, string $text, ?array $media): void
{
    $chatId = (int) $user['id'];
    $link = Db::one("SELECT * FROM {p}links WHERE id = ? LIMIT 1", [(int) $linkId]);
    if (!$link) {
        Telegram::send($chatId, UI::t('not_found', $user));
        Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
        return;
    }
    $body = trim($text);
    if ($body === '' && !$media) {
        Telegram::send($chatId, UI::t('send_text', $user));
        return;
    }
    if ($body === '' && $media) {
        $body = '[media]';
    }
    $msgId = msg_deliver($link, $user, $body, $media ?: []);
    if ($msgId > 0) {
        Telegram::send($chatId, UI::t('saved', $user), [
            'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
    }
    Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
}

function msg_callback(array $user, string $action, string $arg): void
{
    $chatId = (int) $user['id'];
    if ($action === 'reply') {
        $msgId = (int) $arg;
        Db::run("UPDATE {p}users SET state = ?, state_data = ? WHERE id = ?", ['reply_to:' . $msgId, (string) $msgId, $chatId]);
        Telegram::send($chatId, UI::t('send_text', $user), [
            'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
        ]);
        return;
    }
    if ($action === 'block') {
        msg_block($user, (int) $arg);
        return;
    }
    if ($action === 'report') {
        msg_report($user, (int) $arg, null);
        return;
    }
    if ($action === 'resend') {
        msg_resend($user, (int) $arg);
        return;
    }
    if ($action === 'react') {
        // arg format: msgId:emoji — handled in bot router separately
        return;
    }
}
