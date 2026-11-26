<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasResponsiveImage;
use App\Models\Concerns\UsesTimezoneTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BoardGame extends Model
{
    use HasFactory, HasLocalizedFields, HasResponsiveImage, UsesTimezoneTimestamps;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'extra_categories' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'min_players' => 'integer',
            'max_players' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return list<string> */
    public function categories(): array
    {
        return array_values(array_unique(array_merge([$this->category], $this->extra_categories ?? [])));
    }

    public function name(string $locale): string
    {
        return (string) $this->localized('name', $locale);
    }

    public function description(string $locale): ?string
    {
        return $this->localized('description', $locale);
    }

    public function players(): ?string
    {
        if ($this->min_players && $this->max_players) {
            return $this->min_players === $this->max_players ? (string) $this->min_players : "{$this->min_players}–{$this->max_players}";
        }

        return $this->min_players ? "{$this->min_players}+" : null;
    }

    public function toPublicArray(string $locale): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name($locale),
            'description' => $this->description($locale),
            'categories' => $this->categories(),
            'players' => $this->players(),
            'image' => $this->imageUrl(),
            'srcset' => $this->srcset(),
        ];
    }
}
