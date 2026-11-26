<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'На модерации',
            self::Published => 'Опубликован',
            self::Rejected => 'Отклонён',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Pending => '🕓',
            self::Published => '✅',
            self::Rejected => '❌',
        };
    }
}
