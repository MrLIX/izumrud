<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;

class TelegramSetWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {--delete}';

    protected $description = 'Зарегистрировать webhook бота: APP_URL/api/telegram/webhook с секретным заголовком';

    public function handle(TelegramClient $telegram): int
    {
        if ($this->option('delete')) {
            $telegram->call('deleteWebhook', []);
            $this->info('Webhook удалён.');

            return self::SUCCESS;
        }

        $secret = (string) config('izumrud.telegram.webhook_secret');
        if (strlen($secret) < 16 || ! preg_match('/^[A-Za-z0-9_-]+$/', $secret)) {
            $this->error('TELEGRAM_WEBHOOK_SECRET: минимум 16 символов A-Z, a-z, 0-9, _ и -.');

            return self::FAILURE;
        }

        $url = rtrim((string) config('app.url'), '/').'/api/telegram/webhook';
        $telegram->call('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => false,
        ]);
        $this->info("Webhook: {$url}");

        return self::SUCCESS;
    }
}
