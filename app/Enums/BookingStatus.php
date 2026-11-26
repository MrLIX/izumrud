<?php

namespace App\Enums;

enum BookingStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Новая',
            self::Contacted => 'Связались',
            self::Confirmed => 'Подтверждена',
            self::Rejected => 'Отклонена',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::New => '🆕',
            self::Contacted => '📞',
            self::Confirmed => '✅',
            self::Rejected => '❌',
        };
    }

    /** @return list<self> Статусы, в которые можно перейти из текущего. */
    public function transitions(): array
    {
        return match ($this) {
            self::New => [self::Contacted, self::Confirmed, self::Rejected],
            self::Contacted => [self::Confirmed, self::Rejected],
            self::Confirmed => [self::Rejected],
            self::Rejected => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->transitions(), true);
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::New => 'Вернуть в новые',
            self::Contacted => 'Связались',
            self::Confirmed => 'Подтвердить',
            self::Rejected => 'Отклонить',
        };
    }
}
