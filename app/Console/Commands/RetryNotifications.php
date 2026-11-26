<?php

namespace App\Console\Commands;

use App\Enums\NotificationStatus;
use App\Jobs\SendBookingNotification;
use App\Jobs\SendReviewNotification;
use App\Models\Booking;
use App\Models\Review;
use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;

/** Повторная отправка недоставленных уведомлений (после сбоя или после настройки Telegram). */
class RetryNotifications extends Command
{
    protected $signature = 'notifications:retry {--include-skipped : Также отправить заявки, пришедшие до настройки Telegram}';

    protected $description = 'Повторно поставить в очередь недоставленные Telegram-уведомления';

    public function handle(TelegramClient $telegram): int
    {
        if (! $telegram->isConfigured()) {
            $this->warn('Telegram не настроен (TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID).');

            return self::SUCCESS;
        }

        $statuses = [NotificationStatus::Failed];
        if ($this->option('include-skipped')) {
            $statuses[] = NotificationStatus::Skipped;
        }
        // "pending" дольше 30 минут — задача могла потеряться.
        $stale = fn ($q) => $q->whereIn('notification_status', $statuses)
            ->orWhere(fn ($q) => $q->where('notification_status', NotificationStatus::Pending)->where('created_at', '<', now()->subMinutes(30)));

        $b = Booking::whereNull('telegram_message_id')->where($stale)->where('created_at', '>', now()->subDays(14))->pluck('id');
        $r = Review::whereNull('telegram_message_id')->where($stale)->where('created_at', '>', now()->subDays(14))->pluck('id');

        $b->each(fn ($id) => SendBookingNotification::dispatch($id));
        $r->each(fn ($id) => SendReviewNotification::dispatch($id));

        $this->info("В очередь: заявок {$b->count()}, отзывов {$r->count()}.");

        return self::SUCCESS;
    }
}
