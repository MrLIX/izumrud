<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Jobs\SendBookingNotification;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Aziz',
            'phone' => '+998 90 111 22 33',
            'check_in' => now('Asia/Tashkent')->addDays(5)->toDateString(),
            'check_out' => now('Asia/Tashkent')->addDays(7)->toDateString(),
            'consent' => true,
            'locale' => 'uz',
            'idempotency_key' => (string) Str::uuid(),
            'utm_source' => 'instagram',
            'utm_medium' => 'cpc',
        ], $override);
    }

    public function test_booking_is_saved_and_notification_queued(): void
    {
        Queue::fake();

        $res = $this->postJson('/api/bookings', $this->payload());

        $res->assertCreated()->assertJsonStructure(['id', 'nights', 'message'])->assertJsonPath('nights', 2);
        $this->assertStringNotContainsString('901112233', $res->getContent());

        $b = Booking::firstOrFail();
        $this->assertSame('+998901112233', $b->phone);
        $this->assertSame(BookingStatus::New, $b->status);
        $this->assertSame('instagram / cpc', $b->source);
        $this->assertNotNull($b->consent_at);
        $this->assertGreaterThanOrEqual(1001, $b->id);
        $this->assertSame(1, $b->statusHistory()->count());
        Queue::assertPushed(SendBookingNotification::class, fn ($j) => $j->bookingId === $b->id);
    }

    public function test_repeated_submit_with_same_key_does_not_duplicate(): void
    {
        Queue::fake();
        $payload = $this->payload();

        $first = $this->postJson('/api/bookings', $payload)->assertCreated();
        $second = $this->postJson('/api/bookings', $payload)->assertOk();

        $this->assertSame($first->json('id'), $second->json('id'));
        $this->assertSame(1, Booking::count());
        Queue::assertPushed(SendBookingNotification::class, 1);
    }

    public function test_same_request_with_new_key_within_window_is_deduplicated(): void
    {
        Queue::fake();
        $this->postJson('/api/bookings', $this->payload())->assertCreated();
        $this->postJson('/api/bookings', $this->payload())->assertOk();

        $this->assertSame(1, Booking::count());
    }

    public function test_source_is_direct_unknown_without_attribution(): void
    {
        Queue::fake();
        $this->postJson('/api/bookings', $this->payload(['utm_source' => null, 'utm_medium' => null]))->assertCreated();

        $this->assertSame('direct/unknown', Booking::first()->source);
    }

    public function test_backend_rejects_invalid_data(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Queue::fake();
        $today = now('Asia/Tashkent');

        $this->postJson('/api/bookings', $this->payload(['check_in' => $today->copy()->subDay()->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('check_in');
        $this->postJson('/api/bookings', $this->payload(['check_out' => $today->copy()->addDays(5)->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('check_out');
        $this->postJson('/api/bookings', $this->payload(['consent' => false]))
            ->assertStatus(422)->assertJsonValidationErrors('consent');
        $this->postJson('/api/bookings', $this->payload(['phone' => '12345']))
            ->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->postJson('/api/bookings', $this->payload(['name' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/bookings', $this->payload(['check_out' => $today->copy()->addDays(60)->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('check_out');
        $this->postJson('/api/bookings', $this->payload(['website' => 'http://spam']))
            ->assertStatus(422);

        $this->assertSame(0, Booking::count());
        Queue::assertNothingPushed();
    }

    public function test_errors_are_localized(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->postJson('/api/bookings', $this->payload(['consent' => false, 'locale' => 'ru']))
            ->assertJsonPath('errors.consent.0', 'Необходимо согласие с условиями.');
        $this->postJson('/api/bookings', $this->payload(['consent' => false, 'locale' => 'uz']))
            ->assertJsonPath('errors.consent.0', 'Shartlarga rozilik bildirish zarur.');
        $this->postJson('/api/bookings', $this->payload(['consent' => false, 'locale' => 'en']))
            ->assertJsonPath('errors.consent.0', 'You need to accept the conditions.');
    }

    public function test_booking_is_rate_limited(): void
    {
        Queue::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/bookings', $this->payload(['phone' => '+99890111223'.$i]));
        }
        $this->postJson('/api/bookings', $this->payload())->assertStatus(429);
    }
}
