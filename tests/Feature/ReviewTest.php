<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Jobs\SendReviewNotification;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge([
            'name' => 'Dilnoza',
            'phone' => '+998 90 111 22 74',
            'visit_date' => now('Asia/Tashkent')->subWeek()->toDateString(),
            'rating' => 5,
            'review_text' => 'Отличное место для семейного отдыха, дети в восторге!',
            'consent' => true,
            'show_masked_phone' => true,
            'locale' => 'ru',
        ], $o);
    }

    public function test_review_goes_to_moderation_and_is_not_public(): void
    {
        Queue::fake();
        $this->postJson('/api/reviews', $this->payload())->assertCreated()
            ->assertJsonPath('message', 'Спасибо за ваш отзыв! Он будет опубликован после модерации.');

        $this->assertSame(ReviewStatus::Pending, Review::first()->status);
        Queue::assertPushed(SendReviewNotification::class);

        $this->getJson('/api/reviews')->assertOk()->assertJsonCount(0, 'data');
        $this->get('/ru')->assertDontSee('Dilnoza');
    }

    public function test_public_api_never_exposes_full_phone(): void
    {
        Review::factory()->published()->create(['phone' => '+998901112274', 'show_masked_phone' => true, 'name' => 'A']);
        Review::factory()->published()->create(['phone' => '+998935556677', 'show_masked_phone' => false, 'name' => 'B']);

        $res = $this->getJson('/api/reviews')->assertOk()->assertJsonCount(2, 'data');
        $json = $res->getContent();
        $this->assertStringNotContainsString('901112274', $json);
        $this->assertStringNotContainsString('935556677', $json);
        $this->assertStringContainsString('+998 90 *** ** 74', $json);
        $this->assertStringNotContainsString('+998 93', $json);

        $html = $this->get('/ru')->getContent();
        $this->assertStringNotContainsString('901112274', $html);
        $this->assertStringNotContainsString('935556677', $html);
    }

    public function test_review_validation(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Queue::fake();
        $this->postJson('/api/reviews', $this->payload(['rating' => 6]))->assertStatus(422)->assertJsonValidationErrors('rating');
        $this->postJson('/api/reviews', $this->payload(['review_text' => 'short']))->assertStatus(422)->assertJsonValidationErrors('review_text');
        $this->postJson('/api/reviews', $this->payload(['review_text' => str_repeat('a', 1600)]))->assertStatus(422)->assertJsonValidationErrors('review_text');
        $this->postJson('/api/reviews', $this->payload(['visit_date' => now()->addDays(3)->toDateString()]))->assertStatus(422)->assertJsonValidationErrors('visit_date');
        $this->postJson('/api/reviews', $this->payload(['consent' => false]))->assertStatus(422)->assertJsonValidationErrors('consent');
        $this->assertSame(0, Review::count());
    }

    public function test_empty_state_when_no_reviews(): void
    {
        $this->get('/ru')->assertSee('Здесь появятся отзывы наших гостей', false);
    }

    public function test_real_guest_reviews_from_owner_are_published_with_masked_phone(): void
    {
        $this->seed(\Database\Seeders\GuestReviewsSeeder::class);
        $this->seed(\Database\Seeders\GuestReviewsSeeder::class); // повторный запуск без дублей
        $this->assertSame(3, \App\Models\Review::published()->count());

        $html = $this->get('/ru')->assertOk()->getContent();

        $this->assertStringContainsString('Дача жуда зур, навараларим билан мазза килду', $html);
        $this->assertStringContainsString('+998 94 *** 33 35', $html);
        $this->assertStringContainsString('Гость', $html);
        $this->assertSame(0, \App\Models\Review::where('notification_status', 'pending')->count());
    }
}
