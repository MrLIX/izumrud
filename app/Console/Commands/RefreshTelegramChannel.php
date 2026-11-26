<?php

namespace App\Console\Commands;

use App\Services\TelegramChannelService;
use Illuminate\Console\Command;

class RefreshTelegramChannel extends Command
{
    protected $signature = 'telegram:channel-refresh';

    protected $description = 'Обновить ленту постов публичного Telegram-канала';

    public function handle(TelegramChannelService $channel): int
    {
        if (! $channel->isConfigured()) {
            $this->line('TELEGRAM_CHANNEL не задан — пропуск.');

            return self::SUCCESS;
        }
        $n = $channel->refresh();
        $n < 0 ? $this->warn('Канал недоступен — на сайте остаются последние сохранённые посты.') : $this->info("Сохранено постов: {$n}");

        return self::SUCCESS;
    }
}
