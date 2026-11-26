<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/** Модели с изображением на медиа-диске (локально или S3/Spaces) и WebP-вариантами. */
trait HasResponsiveImage
{
    public function imageUrl(): ?string
    {
        return $this->image_url ? self::mediaUrl($this->image_url) : null;
    }

    public function srcset(): ?string
    {
        if (empty($this->variants)) {
            return null;
        }

        return collect($this->variants)
            ->map(fn (string $path, $width) => self::mediaUrl($path)." {$width}w")
            ->implode(', ');
    }

    public static function mediaUrl(string $path): string
    {
        if (preg_match('#^(https?:)?//#', $path) || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk(config('filesystems.media'))->url($path);
    }
}
