<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        $in = now()->addDays(10)->startOfDay();

        return [
            'name' => 'Test Guest',
            'phone' => '+998901112233',
            'check_in' => $in->toDateString(),
            'check_out' => $in->copy()->addDays(2)->toDateString(),
            'status' => BookingStatus::New,
            'locale' => 'uz',
            'source' => 'direct/unknown',
            'consent_at' => now(),
            'notification_status' => NotificationStatus::Pending,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
