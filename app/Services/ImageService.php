<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Загрузка изображений: проверка содержимого, перекодирование в WebP (метаданные/EXIF и любые
 * встроенные данные удаляются), адаптивные варианты. Исходный файл не сохраняется как есть,
 * поэтому загруженный файл не может быть исполнен.
 */
class ImageService
{
    /** @return array{path: string, variants: array<int, string>, width: int, height: int} */
    public function store(UploadedFile $file, string $folder, string $slug): array
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image.');
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
        };
        if (! $source) {
            throw new RuntimeException('Broken image.');
        }

        $source = $this->applyExifOrientation($source, $file, $info[2]);
        $width = imagesx($source);
        $height = imagesy($source);

        $disk = Storage::disk(config('filesystems.media'));
        $base = $folder.'/'.Str::slug($slug ?: 'izumrud').'-'.Str::lower(Str::random(6));

        $variants = [];
        foreach (config('izumrud.gallery.widths') as $target) {
            if ($target > $width && $variants) {
                continue;
            }
            $w = min($target, $width);
            $path = "{$base}-{$w}.webp";
            $disk->put($path, $this->encode($source, $w), ['visibility' => 'public', 'ContentType' => 'image/webp', 'CacheControl' => 'public, max-age=31536000, immutable']);
            $variants[$w] = $path;
        }

        imagedestroy($source);
        ksort($variants);

        return [
            'path' => end($variants),
            'variants' => $variants,
            'width' => $width,
            'height' => $height,
        ];
    }

    public function delete(?string $path, ?array $variants = null): void
    {
        $disk = Storage::disk(config('filesystems.media'));
        $paths = array_filter(array_unique(array_merge([$path], array_values($variants ?? []))));
        foreach ($paths as $p) {
            if (! preg_match('#^(https?:)?//#', $p) && ! str_starts_with($p, '/')) {
                $disk->delete($p);
            }
        }
    }

    private function encode(\GdImage $source, int $width): string
    {
        $height = (int) round(imagesy($source) * $width / imagesx($source));
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        imagewebp($canvas, null, 80);
        $data = (string) ob_get_clean();
        imagedestroy($canvas);

        return $data;
    }

    private function applyExifOrientation(\GdImage $image, UploadedFile $file, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($file->getRealPath());
        $rotated = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        return $rotated ?: $image;
    }
}
