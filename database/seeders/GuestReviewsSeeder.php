<?php

namespace Database\Seeders;

use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Отзывы реальных гостей, переданные владельцем (тексты — как написали гости, без правок).
 * Имён гости не указали — на сайте показывается «Гость». Полных номеров нет, поэтому скрытый
 * номер хранится сразу в готовом виде. Оценку гости не ставили — указана 5, её можно поменять в /admin.
 * Запуск: php artisan db:seed --class=GuestReviewsSeeder (повторный запуск дублей не создаёт).
 */
class GuestReviewsSeeder extends Seeder
{
    public const REVIEWS = [
        ['date' => '2026-11-03', 'phone' => '+998 93 *** 99 33', 'text' => 'Дача жуда хам зур, оилавий мазза килиб дам олдик. Асосийси покиза, хамма керели нарсалар бор.'],
        ['date' => '2026-11-06', 'phone' => '+998 93 *** 96 95', 'text' => 'Дача жуда зур, навараларим билан мазза килду, Аллох рози булсин, рахмат!'],
        ['date' => '2026-11-08', 'phone' => '+998 94 *** 33 35', 'text' => 'Vapshe zorakan manga rassa yoqdi zorlariga chiqmande lekin bu dacha shirin va fayizli joyakan yana chiqsek faqat silaga tel qilaman'],
    ];

    public function run(): void
    {
        foreach (self::REVIEWS as $r) {
            $at = Carbon::parse($r['date'].' 12:00', config('app.timezone'));
            $review = Review::firstOrNew(['review_text' => $r['text']]);
            if ($review->exists) {
                continue;
            }
            $review->forceFill([
                'name' => '',
                'phone' => null,
                'phone_display' => $r['phone'],
                'rating' => 5,
                'visit_date' => $r['date'],
                'status' => 'published',
                'locale' => 'uz',
                'is_verified' => true,
                'show_masked_phone' => true,
                'published_at' => $at,
                'notification_status' => 'skipped', // владельцу в Telegram не уходит
            ]);
            $review->created_at = $at;
            $review->updated_at = $at;
            $review->save();
        }
    }
}
