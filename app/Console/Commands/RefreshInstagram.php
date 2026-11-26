<?php

namespace App\Console\Commands;

use App\Services\InstagramService;
use Illuminate\Console\Command;

class RefreshInstagram extends Command
{
    protected $signature = 'instagram:refresh';

    protected $description = 'Обновить кеш публикаций Instagram';

    public function handle(InstagramService $instagram): int
    {
        if (! $instagram->isConfigured()) {
            $this->line('Instagram не настроен — пропуск.');

            return self::SUCCESS;
        }
        $n = $instagram->refresh();
        $n < 0 ? $this->warn('Ошибка API — показываются последние сохранённые публикации.') : $this->info("Сохранено публикаций: {$n}");

        return self::SUCCESS;
    }
}
