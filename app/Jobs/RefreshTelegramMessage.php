<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Models\Review;
use App\Services\Telegram\MessageFormatter;
use App\Services\Telegram\TelegramClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Обновляет текст и кнопки ранее отправленного сообщения после смены статуса (например, из админки). */
class RefreshTelegramMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $type, public int $id)
    {
        $this->afterCommit();
    }

    public function handle(TelegramClient $telegram, MessageFormatter $formatter): void
    {
        if (! $telegram->isConfigured()) {
            return;
        }

        if ($this->type === 'booking' && ($b = Booking::find($this->id)) && $b->telegram_message_id) {
            $telegram->editMessage($telegram->chatId(), $b->telegram_message_id, $formatter->booking($b), $formatter->bookingKeyboard($b));
        }

        if ($this->type === 'review' && ($r = Review::find($this->id)) && $r->telegram_message_id) {
            $telegram->editMessage($telegram->chatId(), $r->telegram_message_id, $formatter->review($r), $formatter->reviewKeyboard($r));
        }
    }
}
