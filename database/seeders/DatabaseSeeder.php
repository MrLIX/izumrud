<?php

namespace Database\Seeders;

use App\Models\BoardGame;
use Illuminate\Database\Seeder;

/**
 * Безопасные начальные данные: только коллекция настольных игр из ТЗ (названия и категории).
 * Фото, количество игроков и описания владелец добавляет в /admin/games — ничего не выдумываем.
 * Плюс отзывы реальных гостей, переданные владельцем (GuestReviewsSeeder). Галерея и заявки не создаются.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            ['Monopoly', 'Monopoliya', 'Монополия', 'Monopoly', 'family', ['strategy']],
            ['mafia', 'Mafiya', 'Мафия', 'Mafia', 'party', []],
            ['uno', 'UNO', 'UNO', 'UNO', 'family', ['party']],
            ['bunker', 'Bunker', 'Бункер', 'Bunker', 'party', ['strategy']],
            ['loto', 'Loto', 'Лото', 'Lotto', 'classic', ['family']],
            ['domino', 'Domino', 'Домино', 'Dominoes', 'classic', []],
            ['chess', 'Shaxmat', 'Шахматы', 'Chess', 'classic', ['strategy']],
            ['checkers', 'Shashka', 'Шашки', 'Checkers', 'classic', []],
            ['jenga', 'Jenga', 'Дженга', 'Jenga', 'family', ['party']],
        ];

        foreach ($games as $i => [$key, $uz, $ru, $en, $cat, $extra]) {
            BoardGame::firstOrCreate(['name_en' => $en], [
                'name_uz' => $uz,
                'name_ru' => $ru,
                'category' => $cat,
                'extra_categories' => $extra,
                'sort_order' => ($i + 1) * 10,
                'is_active' => true,
            ]);
        }

        $this->call(GuestReviewsSeeder::class);
    }
}
