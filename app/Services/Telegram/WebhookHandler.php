<?php

namespace App\Services\Telegram;

use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Services\BookingService;
use App\Services\ReviewService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Обработка callback-кнопок владельца. Доступ — только allowlist user ID в разрешённом чате. */
class WebhookHandler
{
    public function __construct(
        private TelegramClient $telegram,
        private MessageFormatter $formatter,
        private BookingService $bookings,
        private ReviewService $reviews,
    ) {}

    public function handle(array $update): void
    {
        // Повторная доставка одного update — игнорируем.
        if (isset($update['update_id']) && ! Cache::add('tg-update-'.$update['update_id'], 1, now()->addDay())) {
            return;
        }

        if (isset($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);

            return;
        }

        $message = $update['message'] ?? null;
        if ($message && ($message['text'] ?? '') !== '' && str_starts_with($message['text'], '/id')) {
            // Подсказка при настройке: показать chat ID и user ID (только тем, кто уже пишет боту).
            $this->telegram->call('sendMessage', [
                'chat_id' => $message['chat']['id'],
                'text' => "chat_id: {$message['chat']['id']}\nuser_id: ".($message['from']['id'] ?? '—'),
            ]);
        }
    }

    private function handleCallback(array $cb): void
    {
        $callbackId = (string) ($cb['id'] ?? '');
        $userId = (int) ($cb['from']['id'] ?? 0);
        $chatId = (string) ($cb['message']['chat']['id'] ?? '');
        $messageId = (int) ($cb['message']['message_id'] ?? 0);
        $actorName = trim(($cb['from']['first_name'] ?? '').' '.($cb['from']['last_name'] ?? '')) ?: ('@'.($cb['from']['username'] ?? $userId));

        if (! in_array($userId, config('izumrud.telegram.admin_ids'), true) || $chatId !== (string) config('izumrud.telegram.chat_id')) {
            Log::notice('Telegram callback from non-allowed user', ['user_id' => $userId, 'chat_id' => $chatId]);
            $this->telegram->answerCallback($callbackId, '⛔ Нет доступа', true);

            return;
        }

        if (! preg_match('/^([br]):(\d+):([a-z]+)$/', (string) ($cb['data'] ?? ''), $m)) {
            $this->telegram->answerCallback($callbackId, 'Неизвестная команда');

            return;
        }

        [, $type, $id, $status] = $m;

        if ($type === 'b') {
            $booking = Booking::find($id);
            $to = BookingStatus::tryFrom($status);
            if (! $booking || ! $to) {
                $this->telegram->answerCallback($callbackId, 'Заявка не найдена', true);

                return;
            }
            $changed = $this->bookings->changeStatus($booking, $to, 'telegram', (string) $userId, $actorName, false);
            $this->telegram->answerCallback($callbackId, $changed ? 'Статус: '.$to->label() : 'Без изменений: '.$booking->status->label());
            $this->safeEdit($chatId, $messageId, $this->formatter->booking($booking->fresh()), $this->formatter->bookingKeyboard($booking->fresh()));

            return;
        }

        $review = Review::find($id);
        $to = ReviewStatus::tryFrom($status);
        if (! $review || ! $to || $to === ReviewStatus::Pending) {
            $this->telegram->answerCallback($callbackId, 'Отзыв не найден', true);

            return;
        }
        $changed = $this->reviews->changeStatus($review, $to, 'telegram', (string) $userId, $actorName, false);
        $this->telegram->answerCallback($callbackId, $changed ? 'Статус: '.$to->label() : 'Без изменений: '.$review->status->label());
        $this->safeEdit($chatId, $messageId, $this->formatter->review($review->fresh()), $this->formatter->reviewKeyboard($review->fresh()));
    }

    private function safeEdit(string $chatId, int $messageId, string $text, array $keyboard): void
    {
        if (! $messageId) {
            return;
        }
        try {
            $this->telegram->editMessage($chatId, $messageId, $text, $keyboard);
        } catch (\Throwable $e) {
            Log::warning('Telegram edit failed', ['error' => $e->getMessage()]);
        }
    }
}
