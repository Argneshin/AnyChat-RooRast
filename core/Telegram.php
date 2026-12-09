<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/

/**
 * کلاینت API تلگرام.
 */
final class Telegram
{
    private static string $token = '';
    private static string $api = 'https://api.telegram.org/bot';

    public static function boot(string $token): void
    {
        self::$token = $token;
    }

    public static function call(string $method, array $params = [], int $timeout = 20): array
    {
        if (self::$token === '') {
            return ['ok' => false, 'description' => 'token is empty'];
        }
        $ch = curl_init(self::$api . self::$token . '/' . $method);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $params,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            return ['ok' => false, 'description' => $err ?: 'curl failed'];
        }
        $json = json_decode((string) $raw, true);
        return is_array($json) ? $json : ['ok' => false, 'description' => 'bad json'];
    }

    public static function ok(string $method, array $params = []): bool
    {
        $res = self::call($method, $params);
        return !empty($res['ok']);
    }

    public static function messageId(string $method, array $params = []): int
    {
        $res = self::call($method, $params);
        return (int) ($res['result']['message_id'] ?? 0);
    }

    public static function send(int $chatId, string $text, array $extra = []): int
    {
        return self::messageId('sendMessage', array_merge([
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public static function edit(int $chatId, int $messageId, string $text, ?array $markup = null): bool
    {
        $params = [
            'chat_id'    => $chatId,
            'message_id' => $messageId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ];
        if ($markup !== null) {
            $params['reply_markup'] = json_encode($markup, JSON_UNESCAPED_UNICODE);
        }
        return self::ok('editMessageText', $params);
    }

    public static function answer(string $callbackId, string $text = '', bool $alert = false): void
    {
        if ($callbackId === '') {
            return;
        }
        self::call('answerCallbackQuery', [
            'callback_query_id' => $callbackId,
            'text'              => $text,
            'show_alert'        => $alert,
        ]);
    }

    public static function delete(int $chatId, int $messageId): void
    {
        self::call('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId]);
    }

    public static function copy(int $toChat, int $fromChat, int $messageId, array $extra = []): int
    {
        return self::messageId('copyMessage', array_merge([
            'chat_id'      => $toChat,
            'from_chat_id' => $fromChat,
            'message_id'   => $messageId,
        ], $extra));
    }

    public static function react(int $chatId, int $messageId, string $emoji): bool
    {
        return self::ok('setMessageReaction', [
            'chat_id'    => $chatId,
            'message_id' => $messageId,
            'reaction'   => json_encode([['type' => 'emoji', 'emoji' => $emoji]], JSON_UNESCAPED_UNICODE),
        ]);
    }

    public static function sendPhoto(int $chatId, string $photo, string $caption = '', array $extra = []): int
    {
        return self::messageId('sendPhoto', array_merge([
            'chat_id' => $chatId,
            'photo'   => $photo,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public static function sendVideo(int $chatId, string $video, string $caption = '', array $extra = []): int
    {
        return self::messageId('sendVideo', array_merge([
            'chat_id' => $chatId,
            'video'   => $video,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public static function sendDocument(int $chatId, string $document, string $caption = '', array $extra = []): int
    {
        return self::messageId('sendDocument', array_merge([
            'chat_id' => $chatId,
            'document' => $document,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public static function sendVoice(int $chatId, string $voice, string $caption = '', array $extra = []): int
    {
        return self::messageId('sendVoice', array_merge([
            'chat_id' => $chatId,
            'voice'   => $voice,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public static function sendAudio(int $chatId, string $audio, string $caption = '', array $extra = []): int
    {
        return self::messageId('sendAudio', array_merge([
            'chat_id' => $chatId,
            'audio'   => $audio,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public static function sendSticker(int $chatId, string $sticker, array $extra = []): int
    {
        return self::messageId('sendSticker', array_merge([
            'chat_id' => $chatId,
            'sticker' => $sticker,
        ], $extra));
    }

    public static function sendAnimation(int $chatId, string $animation, string $caption = '', array $extra = []): int
    {
        return self::messageId('sendAnimation', array_merge([
            'chat_id' => $chatId,
            'animation' => $animation,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    public static function fileUrl(string $fileId): ?string
    {
        $res = self::call('getFile', ['file_id' => $fileId]);
        if (empty($res['ok']) || empty($res['result']['file_path'])) {
            return null;
        }
        return 'https://api.telegram.org/file/bot' . self::$token . '/' . $res['result']['file_path'];
    }
}
