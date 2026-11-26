<?php

namespace App\Services;

use App\Models\InstagramPost;
use App\Support\RemoteImage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Лента Instagram через официальный Instagram API (Instagram Login, профессиональный аккаунт).
 * Обновляется по расписанию; на сайте показываются последние успешно загруженные публикации.
 * Превью копируются в собственное хранилище, т.к. CDN-ссылки Instagram со временем истекают.
 */
class InstagramService
{
    public const CACHE_KEY = 'instagram.feed';

    public function isConfigured(): bool
    {
        return filled(config('izumrud.instagram.access_token'));
    }

    /** Публичные поля последних публикаций (в кеше храним массивы, не модели). */
    public function posts(): Collection
    {
        $rows = Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => InstagramPost::query()
            ->orderByDesc('posted_at')->limit(config('izumrud.instagram.limit'))->get()
            ->map(fn (InstagramPost $p) => $p->toPublicArray())->values()->all());

        return collect($rows);
    }

    /** @return int количество сохранённых публикаций, либо -1 при ошибке */
    public function refresh(): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        $base = rtrim(config('izumrud.instagram.api_base'), '/');
        $account = config('izumrud.instagram.account_id') ?: 'me';

        try {
            $response = Http::timeout(15)->retry(2, 500, throw: false)->get("{$base}/{$account}/media", [
                'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
                'limit' => config('izumrud.instagram.limit'),
                'access_token' => config('izumrud.instagram.access_token'),
            ]);
        } catch (Throwable $e) {
            Log::warning('Instagram refresh: connection error');

            return -1;
        }

        if (! $response->successful()) {
            Log::warning('Instagram refresh failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);

            return -1;
        }

        $saved = 0;
        $ids = [];
        foreach ($response->json('data', []) as $item) {
            $imageUrl = $item['media_type'] === 'VIDEO' ? ($item['thumbnail_url'] ?? null) : ($item['media_url'] ?? null);
            $post = InstagramPost::firstOrNew(['instagram_id' => (string) $item['id']]);
            $post->fill([
                'media_type' => $item['media_type'],
                'permalink' => $item['permalink'],
                'caption' => $item['caption'] ?? null,
                'posted_at' => $item['timestamp'] ?? null,
                'fetched_at' => now(),
            ]);

            if ($imageUrl && ! $post->image_path) {
                $post->image_path = RemoteImage::storeWebp($imageUrl, "instagram/izumrud-instagram-{$item['id']}.webp");
            }
            $post->save();
            $ids[] = $post->id;
            $saved++;
        }

        if ($ids) {
            // Удаляем устаревшие публикации (и их превью).
            InstagramPost::whereNotIn('id', $ids)->get()->each(function (InstagramPost $old) {
                if ($old->image_path) {
                    Storage::disk(config('filesystems.media'))->delete($old->image_path);
                }
                $old->delete();
            });
        }

        Cache::forget(self::CACHE_KEY);

        return $saved;
    }
}
