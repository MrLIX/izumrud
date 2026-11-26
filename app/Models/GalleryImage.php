<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasResponsiveImage;
use App\Models\Concerns\UsesTimezoneTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use HasFactory, HasLocalizedFields, HasResponsiveImage, UsesTimezoneTimestamps;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function alt(string $locale): string
    {
        return (string) $this->localized('alt', $locale);
    }

    public function toPublicArray(string $locale): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'alt' => $this->alt($locale),
            'src' => $this->imageUrl(),
            'srcset' => $this->srcset(),
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
