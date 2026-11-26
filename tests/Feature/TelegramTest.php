<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\NotificationStatus;
use App\Enums\ReviewStatus;
use App\Jobs\SendBookingNotification;
use App\Models\Booking;
use App\Models\Review;
use App\Services\Telegram\MessageFormatter;
use App\Services\Telegram\TelegramClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-webhook-secret-123';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'izumrud.telegram.bot_token' => '123:TEST',
            'izumrud.telegram.chat_id' => '-100500',
            'izumrud.telegram.admin_ids' => [111],
            'izumrud.telegram.webhook_secret' => self::SECRET,
        ]);
    }

    public function test_notification_is_sent_and_message_id_stored(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 77]])]);
        $b = Booking::factory()->create(['name' => '<b>Ali</b>']);

        (new SendBookingNotification($b->id))->handle(app(TelegramClient::class), app(MessageFormatter::class));

        $b->refresh();
        $this->assertSame(77, (int) $b->telegram_message_id);
        $this->assertSame(NotificationStatus::Sent, $b->notification_status);
        Http::assertSent(function (Request $r) use ($b) {
            return str_contains($r->url(), '/sendMessage')
                && str_contains($r['text'], "#{$b->id}")
                && str_contains($r['text'], '&lt;b&gt;Ali&lt;/b&gt;') // экранирование
                && $r['reply_markup']['inline_keyboard'][0][0]['callback_data'] === "b:{$b->id}:contacted";
        });
    }

    public function test_telegram_failure_keeps_booking_and_retries(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Gateway'], 502)]);
        $b = Booking::factory()->create();

        try {
            (new SendBookingNotification($b->id))->handle(app(TelegramClient::class), app(MessageFormatter::class));
            $this->fail('Expected exception for retry');
        } catch (\RuntimeException) {
        }

        $this->assertDatabaseHas('bookings', ['id' => $b->id, 'telegram_message_id' => null]);
        $this->assertSame(1, $b->fresh()->notification_attempts);
    }

    public function test_failure_through_queue_does_not_lose_booking(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response('', 500)]);
        $this->postJson('/api/bookings', [
            'name' => 'Ali', 'phone' => '+998901112233', 'consent' => true, 'locale' => 'ru',
            'check_in' => now('Asia/Tashkent')->addDays(3)->toDateString(),
            'check_out' => now('Asia/Tashkent')->addDays(4)->toDateString(),
            'idempotency_key' => '4f1d7c3a-2b2a-4c6e-9d43-1b8f0d1a2e33',
        ])->assertCreated();

        $this->assertSame(1, Booking::count());
    }

    public function test_already_sent_notification_is_not_sent_again(): void
    {
        Http::fake();
        $b = Booking::factory()->create(['telegram_message_id' => 5, 'notification_status' => NotificationStatus::Sent]);
        (new SendBookingNotification($b->id))->handle(app(TelegramClient::class), app(MessageFormatter::class));
        Http::assertNothingSent();
    }

    public function test_unconfigured_telegram_marks_skipped(): void
    {
        config(['izumrud.telegram.bot_token' => null]);
        Http::fake();
        $b = Booking::factory()->create();
        (new SendBookingNotification($b->id))->handle(app(TelegramClient::class), app(MessageFormatter::class));
        $this->assertSame(NotificationStatus::Skipped, $b->fresh()->notification_status);
        Http::assertNothingSent();
    }

    private function cb(string $data, int $userId = 111, string $chatId = '-100500', int $updateId = 1): array
    {
        return [
            'update_id' => $updateId,
            'callback_query' => [
                'id' => 'cb'.$updateId,
                'from' => ['id' => $userId, 'first_name' => 'Owner'],
                'message' => ['message_id' => 77, 'chat' => ['id' => (int) $chatId]],
                'data' => $data,
            ],
        ];
    }

    private function webhook(array $payload, string $secret = self::SECRET)
    {
        return $this->postJson('/api/telegram/webhook', $payload, ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }

    public function test_webhook_requires_secret(): void
    {
        $b = Booking::factory()->create();
        $this->webhook($this->cb("b:{$b->id}:confirmed"), 'wrong')->assertForbidden();
        $this->assertSame(BookingStatus::New, $b->fresh()->status);
    }

    public function test_only_allowed_admins_can_change_status(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);
        $b = Booking::factory()->create();

        $this->webhook($this->cb("b:{$b->id}:confirmed", userId: 999))->assertOk();
        $this->assertSame(BookingStatus::New, $b->fresh()->status);

        $this->webhook($this->cb("b:{$b->id}:confirmed", chatId: '-1', updateId: 2))->assertOk();
        $this->assertSame(BookingStatus::New, $b->fresh()->status);
    }

    public function test_admin_changes_status_idempotently_with_history(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);
        $b = Booking::factory()->create();

        $this->webhook($this->cb("b:{$b->id}:contacted", updateId: 10))->assertOk();
        $this->assertSame(BookingStatus::Contacted, $b->fresh()->status);

        // Повтор того же update и повторное нажатие кнопки — без повторного изменения.
        $this->webhook($this->cb("b:{$b->id}:contacted", updateId: 10))->assertOk();
        $this->webhook($this->cb("b:{$b->id}:contacted", updateId: 11))->assertOk();
        $this->assertSame(1, $b->statusHistory()->where('actor_type', 'telegram')->count());

        $this->webhook($this->cb("b:{$b->id}:confirmed", updateId: 12))->assertOk();
        $h = $b->statusHistory()->first();
        $this->assertSame(['contacted', 'confirmed', 'telegram', '111'], [$h->from_status, $h->to_status, $h->actor_type, $h->actor_id]);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/editMessageText') && str_contains($r['text'], 'Подтверждена'));
    }

    public function test_review_can_be_published_from_telegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);
        $r = Review::factory()->create();

        $this->webhook($this->cb("r:{$r->id}:published", updateId: 20))->assertOk();
        $r->refresh();
        $this->assertSame(ReviewStatus::Published, $r->status);
        $this->assertNotNull($r->published_at);

        $publishedAt = $r->published_at;
        $this->webhook($this->cb("r:{$r->id}:published", updateId: 21))->assertOk();
        $this->assertEquals($publishedAt, $r->fresh()->published_at);
    }
}
