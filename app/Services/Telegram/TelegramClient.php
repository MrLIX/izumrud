<?php

namespace App\Services\Telegram;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Минимальный клиент Telegram Bot API. Токен остаётся на backend и не пишется в логи. */
class TelegramClient
{
    public function isConfigured(): bool
    {
        return filled(config('izumrud.telegram.bot_token')) && filled(config('izumrud.telegram.chat_id'));
    }

    public function chatId(): string
    {
        return (string) config('izumrud.telegram.chat_id');
    }

    /** @return array<string, mixed> result */
    public function call(string $method, array $payload): array
    {
        $token = (string) config('izumrud.telegram.bot_token');
        if ($token === '') {
            throw new RuntimeException('Telegram bot token is not configured.');
        }

        $url = rtrim((string) config('izumrud.telegram.api_base'), '/')."/bot{$token}/{$method}";

        try {
            $response = Http::timeout(10)->connectTimeout(5)->acceptJson()->asJson()->post($url, $payload);
        } catch (ConnectionException $e) {
            // Сообщение исключения содержит URL с токеном — не пробрасываем его.
            throw new RuntimeException("Telegram {$method}: connection error.");
        }

        $data = $response->json() ?? [];
        if (! $response->successful() || ! ($data['ok'] ?? false)) {
            $description = (string) ($data['description'] ?? 'HTTP '.$response->status());
            // "message is not modified" — не ошибка (идемпотентное обновление).
            if (str_contains($description, 'message is not modified')) {
                return [];
            }
            throw new TelegramApiException("Telegram {$method}: {$description}", $response->status(), $data['parameters']['retry_after'] ?? null);
        }

        return is_array($data['result'] ?? null) ? $data['result'] : [];
    }

    public function sendMessage(string $text, ?array $keyboard = null): array
    {
        return $this->call('sendMessage', array_filter([
            'chat_id' => $this->chatId(),
            'text' => $text,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            'reply_markup' => $keyboard ? ['inline_keyboard' => $keyboard] : null,
        ]));
    }

    public function editMessage(string|int $chatId, int $messageId, string $text, ?array $keyboard = null): void
    {
        $this->call('editMessageText', [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            'reply_markup' => ['inline_keyboard' => $keyboard ?? []],
        ]);
    }

    public function answerCallback(string $callbackId, string $text = '', bool $alert = false): void
    {
        try {
            $this->call('answerCallbackQuery', ['callback_query_id' => $callbackId, 'text' => mb_substr($text, 0, 190), 'show_alert' => $alert]);
        } catch (\Throwable) {
            // Ответ на callback не критичен.
        }
    }

    public static function escape(?string $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
