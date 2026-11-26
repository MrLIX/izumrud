<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Скачивает картинку соцсети и сохраняет уменьшенную WebP-копию на медиа-диск (CDN-ссылки соцсетей истекают). */
final class RemoteImage
{
    public static function storeWebp(string $url, string $path, int $maxWidth = 640): ?string
    {
        try {
            $res = Http::timeout(20)->get($url);
            if (! $res->successful() || ! str_starts_with((string) $res->header('Content-Type'), 'image/')) {
                return null;
            }
            $img = @imagecreatefromstring($res->body());
            if (! $img) {
                return null;
            }
            $w = min($maxWidth, imagesx($img));
            $h = (int) round(imagesy($img) * $w / imagesx($img));
            $canvas = imagecreatetruecolor($w, $h);
            imagecopyresampled($canvas, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
            ob_start();
            imagewebp($canvas, null, 78);
            Storage::disk(config('filesystems.media'))->put($path, (string) ob_get_clean(), ['visibility' => 'public', 'ContentType' => 'image/webp']);

            return $path;
        } catch (Throwable) {
            return null;
        }
    }
}
