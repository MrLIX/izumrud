<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Models\BoardGame;
use App\Models\Booking;
use App\Models\GalleryImage;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_admin(): void
    {
        foreach (['/admin', '/admin/reviews', '/admin/gallery', '/admin/games', '/admin/bookings'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $r = Review::factory()->create();
        $this->post("/admin/reviews/{$r->id}/status", ['status' => 'published'])->assertRedirect('/admin/login');
        $this->assertSame(ReviewStatus::Pending, $r->fresh()->status);
    }

    public function test_login_and_rate_limit(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.test', 'password' => 'correct-horse-battery']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'owner@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/admin/login', ['email' => 'owner@example.test', 'password' => 'correct-horse-battery'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_successful_login(): void
    {
        User::factory()->create(['email' => 'owner@example.test', 'password' => 'correct-horse-battery']);
        $this->post('/admin/login', ['email' => 'owner@example.test', 'password' => 'correct-horse-battery'])->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->get('/admin')->assertOk()->assertSee('Обзор');
    }

    public function test_admin_moderates_and_adds_reviews(): void
    {
        Queue::fake();
        $admin = User::factory()->create();
        $r = Review::factory()->create();

        $this->actingAs($admin)->post("/admin/reviews/{$r->id}/status", ['status' => 'published'])->assertRedirect();
        $this->assertSame(ReviewStatus::Published, $r->fresh()->status);
        $this->assertSame('admin', $r->statusHistory()->first()->actor_type);

        $this->actingAs($admin)->post('/admin/reviews', [
            'name' => 'Real guest', 'phone' => '', 'rating' => 4, 'review_text' => 'Very nice and calm place.',
            'visit_date' => now()->subMonth()->toDateString(), 'locale' => 'en', 'status' => 'published', 'is_verified' => 1,
        ])->assertRedirect('/admin/reviews');
        $added = Review::where('name', 'Real guest')->firstOrFail();
        $this->assertTrue($added->is_verified);
        $this->assertSame(ReviewStatus::Published, $added->status);

        $this->actingAs($admin)->delete("/admin/reviews/{$added->id}")->assertRedirect();
        $this->assertModelMissing($added);
    }

    public function test_gallery_upload_creates_webp_variants_and_rejects_non_images(): void
    {
        Storage::fake('public');
        config(['filesystems.media' => 'public']);
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/admin/gallery', [
            'image' => UploadedFile::fake()->image('pool.jpg', 1800, 1200),
            'category' => 'pools', 'alt_uz' => 'Basseyn', 'alt_ru' => 'Бассейн', 'alt_en' => 'Pool',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $img = GalleryImage::firstOrFail();
        $this->assertStringEndsWith('.webp', $img->image_url);
        $this->assertCount(3, $img->variants);
        foreach ($img->variants as $path) {
            Storage::disk('public')->assertExists($path);
        }
        $this->getJson('/api/gallery?locale=en')->assertJsonPath('data.0.alt', 'Pool');

        $this->actingAs($admin)->post('/admin/gallery', [
            'image' => UploadedFile::fake()->create('shell.php.jpg', 10, 'application/x-php'),
            'category' => 'pools', 'alt_uz' => 'x', 'alt_ru' => 'x',
        ])->assertSessionHasErrors('image');
        $this->assertSame(1, GalleryImage::count());

        $this->actingAs($admin)->delete("/admin/gallery/{$img->id}")->assertRedirect();
        Storage::disk('public')->assertMissing($img->image_url);
    }

    public function test_all_admin_screens_render(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $booking = Booking::factory()->create();
        $review = Review::factory()->create();
        $game = BoardGame::first();

        foreach (['/admin', '/admin/bookings', "/admin/bookings/{$booking->id}", '/admin/reviews', '/admin/reviews/create',
            "/admin/reviews/{$review->id}/edit", '/admin/gallery', '/admin/games', '/admin/games/create', "/admin/games/{$game->id}/edit"] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/admin/bookings')->assertSee('+998 90 111 22 33');
    }
}
