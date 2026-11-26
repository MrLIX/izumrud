<?php

namespace App\Services;

use App\Enums\NotificationStatus;
use App\Enums\ReviewStatus;
use App\Jobs\RefreshTelegramMessage;
use App\Jobs\SendReviewNotification;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReviewService
{
    /** @return array{0: Review, 1: bool} */
    public function submit(array $data): array
    {
        if (! empty($data['idempotency_key']) && ($existing = Review::where('idempotency_key', $data['idempotency_key'])->first())) {
            return [$existing, false];
        }

        $review = DB::transaction(function () use ($data) {
            $review = Review::create([
                ...$data,
                'status' => ReviewStatus::Pending,
                'notification_status' => NotificationStatus::Pending,
                'consent_at' => now(),
                'is_verified' => false,
            ]);
            $review->recordStatusChange(null, ReviewStatus::Pending->value, 'system', null, 'Сайт');

            return $review;
        });

        try {
            SendReviewNotification::dispatch($review->id);
        } catch (Throwable $e) {
            report($e);
        }

        return [$review, true];
    }

    public function changeStatus(Review $review, ReviewStatus $to, string $actorType, ?string $actorId, ?string $actorName, bool $refreshTelegram = true): bool
    {
        return DB::transaction(function () use ($review, $to, $actorType, $actorId, $actorName, $refreshTelegram) {
            $locked = Review::whereKey($review->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === $to) {
                return false;
            }

            $from = $locked->status;
            $locked->update([
                'status' => $to,
                'published_at' => $to === ReviewStatus::Published ? ($locked->published_at ?? now()) : $locked->published_at,
            ]);
            $locked->recordStatusChange($from->value, $to->value, $actorType, $actorId, $actorName);
            $review->setRawAttributes($locked->getAttributes(), true);

            if ($refreshTelegram) {
                RefreshTelegramMessage::dispatch('review', $locked->id);
            }

            return true;
        });
    }
}
