<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\Booking;
use App\Services\Telegram\MessageFormatter;
use App\Services\Telegram\TelegramApiException;
use App\Services\Telegram\TelegramClient;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Доставка уведомления о заявке владельцу. Ставится после коммита транзакции.
 * Идемпотентна: если сообщение уже отправлено (есть telegram_message_id), повторно не шлёт.
 */
class SendBookingNotification implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 8;

    public int $uniqueFor = 3600;

    public function __construct(public int $bookingId)
    {
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        return 'booking-'.$this->bookingId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 30, 60, 300, 900, 1800, 3600];
    }

    public function handle(TelegramClient $telegram, MessageFormatter $formatter): void
    {
        $lock = Cache::lock('tg-booking-'.$this->bookingId, 60);
        if (! $lock->get()) {
            $this->release(15);

            return;
        }

        try {
            $booking = Booking::find($this->bookingId);
            if (! $booking || $booking->telegram_message_id) {
                return;
            }

            if (! $telegram->isConfigured()) {
                $booking->update(['notification_status' => NotificationStatus::Skipped]);

                return;
            }

            $booking->increment('notification_attempts');

            try {
                $result = $telegram->sendMessage($formatter->booking($booking), $formatter->bookingKeyboard($booking));
            } catch (TelegramApiException $e) {
                Log::warning('Telegram booking notification failed', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
                if ($e->isPermanent()) {
                    $booking->update(['notification_status' => NotificationStatus::Failed]);
                    $this->fail($e);

                    return;
                }
                throw $e;
            }

            $booking->update([
                'telegram_message_id' => $result['message_id'] ?? null,
                'notification_status' => NotificationStatus::Sent,
                'notified_at' => now(),
            ]);
        } finally {
            $lock->release();
        }
    }

    public function failed(?Throwable $e): void
    {
        Booking::whereKey($this->bookingId)->whereNull('telegram_message_id')
            ->update(['notification_status' => NotificationStatus::Failed->value]);
    }
}
