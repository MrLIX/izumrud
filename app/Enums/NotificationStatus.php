<?php

namespace App\Enums;

enum NotificationStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    // Telegram не настроен: заявка сохранена, уведомление будет отправлено после настройки.
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'В очереди',
            self::Sent => 'Доставлено',
            self::Failed => 'Ошибка',
            self::Skipped => 'Telegram не настроен',
        };
    }
}
