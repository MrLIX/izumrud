<?php

namespace App\Models;

use App\Enums\NotificationStatus;
use App\Enums\ReviewStatus;
use App\Models\Concerns\HasStatusHistory;
use App\Models\Concerns\UsesTimezoneTimestamps;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory, HasStatusHistory, UsesTimezoneTimestamps;

    protected $guarded = ['id'];

    protected $hidden = ['phone', 'idempotency_key'];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'notification_status' => NotificationStatus::class,
            'visit_date' => 'date',
            'published_at' => 'datetime',
            'consent_at' => 'datetime',
            'is_verified' => 'boolean',
            'show_masked_phone' => 'boolean',
            'rating' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Published);
    }

    public function maskedPhone(): ?string
    {
        if (! $this->show_masked_phone) {
            return null;
        }

        // Отзывы, добавленные владельцем, хранят уже скрытый номер в готовом виде.
        return $this->phone_display ?: Phone::mask($this->phone);
    }

    /** Имя гостя или «Гость», если имя не указано. */
    public function displayName(): string
    {
        return filled($this->name) ? $this->name : __('site.reviews.guest');
    }

    /** Только безопасные публичные поля — полный телефон никогда не попадает сюда. */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->displayName(),
            'rating' => $this->rating,
            'text' => $this->review_text,
            'visit_date' => $this->visit_date?->toDateString(),
            'published_at' => $this->published_at?->toDateString(),
            'is_verified' => $this->is_verified,
            'masked_phone' => $this->maskedPhone(),
            'locale' => $this->locale,
        ];
    }
}
