<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\Review;
use App\Services\Telegram\MessageFormatter;
use App\Services\Telegram\TelegramApiException;
use App\Services\Telegram\TelegramClient;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendReviewNotification implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 8;

    public int $uniqueFor = 3600;

    public function __construct(public int $reviewId)
    {
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        return 'review-'.$this->reviewId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 30, 60, 300, 900, 1800, 3600];
    }

    public function handle(TelegramClient $telegram, MessageFormatter $formatter): void
    {
        $lock = Cache::lock('tg-review-'.$this->reviewId, 60);
        if (! $lock->get()) {
            $this->release(15);

            return;
        }

        try {
            $review = Review::find($this->reviewId);
            if (! $review || $review->telegram_message_id) {
                return;
            }

            if (! $telegram->isConfigured()) {
                $review->update(['notification_status' => NotificationStatus::Skipped]);

                return;
            }

            $review->increment('notification_attempts');

            try {
                $result = $telegram->sendMessage($formatter->review($review), $formatter->reviewKeyboard($review));
            } catch (TelegramApiException $e) {
                Log::warning('Telegram review notification failed', ['review_id' => $review->id, 'error' => $e->getMessage()]);
                if ($e->isPermanent()) {
                    $review->update(['notification_status' => NotificationStatus::Failed]);
                    $this->fail($e);

                    return;
                }
                throw $e;
            }

            $review->update([
                'telegram_message_id' => $result['message_id'] ?? null,
                'notification_status' => NotificationStatus::Sent,
            ]);
        } finally {
            $lock->release();
        }
    }

    public function failed(?Throwable $e): void
    {
        Review::whereKey($this->reviewId)->whereNull('telegram_message_id')
            ->update(['notification_status' => NotificationStatus::Failed->value]);
    }
}
