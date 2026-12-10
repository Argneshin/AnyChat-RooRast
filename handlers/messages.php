<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * دریافت پیام از کاربر: متن، مدیا، state، ارسال به لینک.
 */

function whisper_start(array $user): void
{
    $chatId = (int) $user['id'];
    // Check if whisper receiving is enabled for this user
    $whisperEnabled = (int) ($user['whisper_enabled'] ?? 1);
    Db::run("UPDATE {p}users SET state = 'whisper_lookup', state_data = NULL WHERE id = ?", [$chatId]);
    Telegram::send($chatId, '📨 نجوا - آیدی عددی یا @username مخاطب را بفرست:', [
        'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
}

function msg_to_specific(array $user): void
{
    $chatId = (int) $user['id'];
    Db::run("UPDATE {p}users SET state = 'send_to_user_lookup', state_data = NULL WHERE id = ?", [$chatId]);
    Telegram::send($chatId, '👤 آیدی عددی یا @username مخاطب را بفرست:', [
        'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
    ]);
}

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
            Db::run("DELETE FROM {p}stranger_queue WHERE user_id = ?", [$chatId]);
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
        // ارسال به مخاطب خاص - مرحله ۱: جستجوی مخاطب
        if ($state === 'send_to_user_lookup') {
            $target = null;
            if (preg_match('/^\d+$/', $text)) {
                $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [(int) $text]);
            } else {
                $t = ltrim($text, '@');
                $target = Db::one("SELECT * FROM {p}users WHERE username = ? LIMIT 1", [$t]);
            }
            if (!$target) {
                Telegram::send($chatId, '❌ کاربر یافت نشد.');
                return;
            }
            $targetId = (int) $target['id'];
            if ($targetId === $chatId) {
                Telegram::send($chatId, '❌ نمی‌توانی به خودت پیام بدهی.');
                return;
            }
            Db::run("UPDATE {p}users SET state = 'send_to_user', state_data = ? WHERE id = ?", [(string) $targetId, $chatId]);
            Telegram::send($chatId, '✍️ پیام خود را بنویس (ناشناس ارسال می‌شود):', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            return;
        }
        // نجوا - مرحله ۱: جستجوی مخاطب
        if ($state === 'whisper_lookup') {
            $target = null;
            if (preg_match('/^\d+$/', $text)) {
                $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [(int) $text]);
            } else {
                $t = ltrim($text, '@');
                $target = Db::one("SELECT * FROM {p}users WHERE username = ? LIMIT 1", [$t]);
            }
            if (!$target) {
                Telegram::send($chatId, '❌ کاربر یافت نشد.');
                return;
            }
            $targetId = (int) $target['id'];
            if ($targetId === $chatId) {
                Telegram::send($chatId, '❌ نمی‌توانی به خودت نجوا بفرستی.');
                return;
            }
            Db::run("UPDATE {p}users SET state = 'whisper_send', state_data = ? WHERE id = ?", [(string) $targetId, $chatId]);
            Telegram::send($chatId, '✍️ متن نجوا را بنویس:', [
                'reply_markup' => json_encode(UI::backKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            return;
        }
        // نجوا - مرحله ۲: ارسال نجوا
        if ($state === 'whisper_send') {
            $targetId = (int) $stateData;
            $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$targetId]);
            if (!$target) {
                Telegram::send($chatId, '❌ کاربر یافت نشد.');
                Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
                return;
            }
            // Check if target has whisper enabled
            $whisperEnabled = (int) ($target['whisper_enabled'] ?? 1);
            if (!$whisperEnabled) {
                Telegram::send($chatId, '❌ این کاربر نجوا را غیرفعال کرده است.');
                Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
                return;
            }
            $msgId = Db::insert(
                "INSERT INTO {p}messages (link_id, from_id, to_id, body, media, media_type, media_file_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [0, $chatId, $targetId, $text, $media ? json_encode($media) : null, $media['type'] ?? null, $media['file_id'] ?? null, time()]
            );
            $fileId = (string) ($media['file_id'] ?? '');
            $mediaType = (string) ($media['type'] ?? '');
            $kb = ['inline_keyboard' => [
                [['text' => '↩️ پاسخ', 'callback_data' => 'cb:msg:reply:' . $msgId, 'style' => 'primary']],
            ]];
            if ($fileId !== '' && $mediaType !== '') {
                $cap = "📨 نجوا جدید:\n\n" . H::e($text);
                $cap = mb_substr($cap, 0, 1024);
                $extra = ['reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE)];
                switch ($mediaType) {
                    case 'photo': Telegram::sendPhoto($targetId, $fileId, $cap, $extra); break;
                    case 'video': Telegram::sendVideo($targetId, $fileId, $cap, $extra); break;
                    case 'document': Telegram::sendDocument($targetId, $fileId, $cap, $extra); break;
                    case 'voice': Telegram::sendVoice($targetId, $fileId, $cap, $extra); break;
                    case 'audio': Telegram::sendAudio($targetId, $fileId, $cap, $extra); break;
                    case 'animation': Telegram::sendAnimation($targetId, $fileId, $cap, $extra); break;
                    default: Telegram::send($targetId, $cap, $extra);
                }
            } else {
                $deliverText = "📨 نجوا جدید:\n\n" . H::e($text);
                Telegram::send($targetId, $deliverText, [
                    'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
                ]);
            }
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, '✅ نجوا ارسال شد.', [
                'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            H::log($chatId, 'whisper_send', ['target' => $targetId, 'msg' => $msgId]);
            return;
        }
        // ارسال به مخاطب خاص - مرحله ۲: ارسال پیام
        if ($state === 'send_to_user') {
            $targetId = (int) $stateData;
            $target = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$targetId]);
            if (!$target) {
                Telegram::send($chatId, '❌ کاربر یافت نشد.');
                Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
                return;
            }
            // تحویل پیام
            $msgId = Db::insert(
                "INSERT INTO {p}messages (link_id, from_id, to_id, body, media, media_type, media_file_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [0, $chatId, $targetId, $text, $media ? json_encode($media) : null, $media['type'] ?? null, $media['file_id'] ?? null, time()]
            );
            // ارسال به گیرنده
            $fileId = (string) ($media['file_id'] ?? '');
            $mediaType = (string) ($media['type'] ?? '');
            $kb = ['inline_keyboard' => [
                [['text' => '↩️ پاسخ', 'callback_data' => 'cb:msg:reply:' . $msgId, 'style' => 'primary']],
            ]];
            if ($fileId !== '' && $mediaType !== '') {
                $cap = "📨 پیام ناشناس جدید:\n\n" . H::e($text);
                $cap = mb_substr($cap, 0, 1024);
                $extra = ['reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE)];
                switch ($mediaType) {
                    case 'photo': Telegram::sendPhoto($targetId, $fileId, $cap, $extra); break;
                    case 'video': Telegram::sendVideo($targetId, $fileId, $cap, $extra); break;
                    case 'document': Telegram::sendDocument($targetId, $fileId, $cap, $extra); break;
                    case 'voice': Telegram::sendVoice($targetId, $fileId, $cap, $extra); break;
                    case 'audio': Telegram::sendAudio($targetId, $fileId, $cap, $extra); break;
                    case 'animation': Telegram::sendAnimation($targetId, $fileId, $cap, $extra); break;
                    default: Telegram::send($targetId, $cap, $extra);
                }
            } else {
                $deliverText = "📨 پیام ناشناس جدید:\n\n" . H::e($text);
                Telegram::send($targetId, $deliverText, [
                    'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE),
                ]);
            }
            Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            Telegram::send($chatId, '✅ پیام ارسال شد.', [
                'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
            ]);
            H::log($chatId, 'msg_to_specific', ['target' => $targetId, 'msg' => $msgId]);
            return;
        }
        // انتظار برای stranger matching
        if ($state === 'stranger_waiting') {
            Telegram::send($chatId, '⏳ هنوز در انتظار یک ناشناس هستید...');
            return;
        }
        // گفتگوی ناشناس (stranger chat)
        if ($state === 'stranger_chat') {
            if (trim($text) === 'پایان' || trim($text) === 'end') {
                // End the chat
                $session = Db::one(
                    "SELECT * FROM {p}stranger_sessions WHERE (user1 = ? OR user2 = ?) AND status = 'active' LIMIT 1",
                    [$chatId, $chatId]
                );
                if ($session) {
                    $partnerId = ((int) $session['user1'] === $chatId) ? (int) $session['user2'] : (int) $session['user1'];
                    Db::run("UPDATE {p}stranger_sessions SET status = 'ended', ended_at = ? WHERE id = ?", [time(), (int) $session['id']]);
                    Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id IN (?, ?)", [$chatId, $partnerId]);
                    Telegram::send($chatId, '👋 گفتگو پایان یافت.', [
                        'reply_markup' => json_encode(UI::mainKeyboard($user), JSON_UNESCAPED_UNICODE),
                    ]);
                    Telegram::send($partnerId, '👋 طرف مقابل گفتگو را پایان داد.', [
                        'reply_markup' => json_encode(UI::mainKeyboard(Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [$partnerId]) ?: $user), JSON_UNESCAPED_UNICODE),
                    ]);
                }
                return;
            }
            // Forward message to partner
            $session = Db::one(
                "SELECT * FROM {p}stranger_sessions WHERE (user1 = ? OR user2 = ?) AND status = 'active' LIMIT 1",
                [$chatId, $chatId]
            );
            if ($session) {
                $partnerId = ((int) $session['user1'] === $chatId) ? (int) $session['user2'] : (int) $session['user1'];
                $fileId = (string) ($media['file_id'] ?? '');
                $mediaType = (string) ($media['type'] ?? '');
                if ($fileId !== '' && $mediaType !== '') {
                    $cap = "💬 " . H::e($text);
                    $cap = mb_substr($cap, 0, 1024);
                    switch ($mediaType) {
                        case 'photo': Telegram::sendPhoto($partnerId, $fileId, $cap); break;
                        case 'video': Telegram::sendVideo($partnerId, $fileId, $cap); break;
                        case 'document': Telegram::sendDocument($partnerId, $fileId, $cap); break;
                        case 'voice': Telegram::sendVoice($partnerId, $fileId, $cap); break;
                        case 'audio': Telegram::sendAudio($partnerId, $fileId, $cap); break;
                        case 'animation': Telegram::sendAnimation($partnerId, $fileId, $cap); break;
                        default: Telegram::send($partnerId, $cap);
                    }
                } else {
                    Telegram::send($partnerId, "💬 " . H::e($text));
                }
            } else {
                Telegram::send($chatId, '❌ گفتگوی فعالی ندارید.');
                Db::run("UPDATE {p}users SET state = NULL, state_data = NULL WHERE id = ?", [$chatId]);
            }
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
    // ارسال به مخاطب خاص در حال انتظار
    if ($state === 'send_to_user_lookup' || $state === 'send_to_user') {
        // handled above, but fallback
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
