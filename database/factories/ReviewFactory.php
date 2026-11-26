<?php

namespace Database\Factories;

use App\Enums\NotificationStatus;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Test Guest',
            'phone' => '+998901112274',
            'rating' => 5,
            'review_text' => 'Test review text that is long enough for validation.',
            'visit_date' => now()->subMonth()->toDateString(),
            'status' => ReviewStatus::Pending,
            'locale' => 'ru',
            'consent_at' => now(),
            'notification_status' => NotificationStatus::Pending,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => ReviewStatus::Published, 'published_at' => now()]);
    }
}
