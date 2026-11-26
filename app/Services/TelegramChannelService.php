<?php

namespace App\Services;

use App\Models\GalleryImage;
use App\Support\RemoteImage;
use App\Support\Site;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Лента публичного Telegram-канала без бота и API-ключей: читаем открытую веб-версию
 * https://t.me/s/<канал>, берём последние посты, превью сохраняем у себя.
 * Обновляется по расписанию; на сайте всегда последние успешно загруженные данные.
 */
class TelegramChannelService
{
    public const CACHE_KEY = 'telegram.channel_feed';

    private const LOCK_KEY = 'telegram.channel_feed.lock';

    public function isConfigured(): bool
    {
        return Site::telegramChannel() !== null;
    }

    /**
     * @return array{channel: array{title: ?string, subscribers: ?string, url: string}, posts: list<array>}|null
     */
    public function feed(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }
        $data = Cache::get(self::CACHE_KEY);
        if (! $data || ($data['username'] ?? null) !== Site::telegramChannel()) {
            // Первый показ: обновляем уже после ответа, чтобы не задерживать страницу.
            if (Cache::add(self::LOCK_KEY, 1, now()->addMinutes(10))) {
                dispatch(fn () => app(self::class)->refresh())->afterResponse();
            }

            return null;
        }

        return $data;
    }

    /** @return int количество постов, либо -1 при ошибке (старые данные остаются) */
    public function refresh(): int
    {
        $username = Site::telegramChannel();
        if (! $username) {
            return 0;
        }

        try {
            $res = Http::timeout(15)->retry(2, 500, throw: false)
                ->withHeaders(['Accept-Language' => 'ru,uz;q=0.9,en;q=0.8'])
                ->withUserAgent('Mozilla/5.0 (compatible; IzumrudSite/1.0)')
                ->get("https://t.me/s/{$username}");
        } catch (Throwable) {
            Log::warning('Telegram channel refresh: connection error');

            return -1;
        }
        if (! $res->successful() || ! str_contains($res->body(), 'tgme_widget_message')) {
            // t.me перенаправляет на страницу контакта, если это не публичный канал.
            Log::warning('Telegram channel refresh failed', ['status' => $res->status()]);

            return -1;
        }

        $parsed = $this->parse($res->body(), $username);
        $old = Cache::get(self::CACHE_KEY);
        $oldImages = collect($old['posts'] ?? [])->pluck('image_path', 'id')->filter();

        $posts = [];
        foreach ($parsed['posts'] as $post) {
            $path = $oldImages[$post['id']] ?? null;
            if (! $path && $post['image_url'] && $this->isTelegramCdn($post['image_url'])) {
                $path = RemoteImage::storeWebp($post['image_url'], 'telegram/izumrud-telegram-'.str_replace('/', '-', $post['id']).'.webp');
            }
            unset($post['image_url']);
            $posts[] = $post + ['image_path' => $path];
        }

        // Превью постов, которые выпали из ленты, удаляем.
        $kept = collect($posts)->pluck('image_path')->filter();
        $oldImages->reject(fn ($p) => $kept->contains($p))
            ->each(fn ($p) => Storage::disk(config('filesystems.media'))->delete($p));

        Cache::forever(self::CACHE_KEY, ['username' => $username, 'channel' => $parsed['channel'], 'posts' => $posts, 'fetched_at' => now()->toIso8601String()]);

        return count($posts);
    }

    /** Разбор HTML веб-версии канала. Публично для тестов. */
    public function parse(string $html, string $username): array
    {
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);
        $cls = fn (string $c) => "contains(concat(' ', normalize-space(@class), ' '), ' {$c} ')";

        $title = $this->text($xp->query("//*[{$cls('tgme_channel_info_header_title')}]")->item(0));
        $subscribers = null;
        foreach ($xp->query("//*[{$cls('tgme_channel_info_counter')}]") as $counter) {
            $type = $this->text($xp->query(".//*[{$cls('counter_type')}]", $counter)->item(0));
            if ($type && preg_match('/subscriber|подписч|obunachi/iu', $type)) {
                $subscribers = $this->text($xp->query(".//*[{$cls('counter_value')}]", $counter)->item(0));
            }
        }

        $posts = [];
        foreach ($xp->query("//*[{$cls('tgme_widget_message')} and @data-post]") as $node) {
            /** @var DOMElement $node */
            $id = $node->getAttribute('data-post');
            if (! preg_match('#^[A-Za-z0-9_]+/\d+$#', $id)) {
                continue;
            }
            // Текст поста (не цитата из ответа).
            $textNode = $xp->query(".//*[{$cls('js-message_text')}]", $node)->item(0);
            $text = $textNode ? $this->richText($doc->saveHTML($textNode)) : null;

            $image = null;
            foreach (['tgme_widget_message_photo_wrap', 'tgme_widget_message_video_thumb', 'link_preview_image'] as $c) {
                $el = $xp->query(".//*[{$cls($c)}]", $node)->item(0);
                if ($el instanceof DOMElement && preg_match("/background-image:\s*url\('([^']+)'\)/", $el->getAttribute('style'), $m)) {
                    $image = str_starts_with($m[1], '//') ? 'https:'.$m[1] : $m[1];
                    break;
                }
            }
            $isVideo = $xp->query(".//*[{$cls('tgme_widget_message_video_player')}]", $node)->length > 0;

            if (! $text && ! $image) {
                continue; // служебные сообщения, опросы и т.п.
            }

            $time = $xp->query(".//*[{$cls('tgme_widget_message_date')}]//time", $node)->item(0);
            $posts[] = [
                'id' => $id,
                'url' => "https://t.me/{$id}",
                'text' => $text,
                'image_url' => $image,
                'video' => $isVideo,
                'views' => $this->text($xp->query(".//*[{$cls('tgme_widget_message_views')}]", $node)->item(0)),
                'date' => $time instanceof DOMElement ? $time->getAttribute('datetime') : null,
            ];
        }

        // На странице посты идут от старых к новым.
        $posts = array_slice(array_reverse($posts), 0, (int) config('izumrud.telegram_feed.limit', 6));

        return [
            'channel' => ['title' => $title, 'subscribers' => $subscribers, 'url' => "https://t.me/{$username}"],
            'posts' => $posts,
        ];
    }

    /** Публичные поля для шаблона. */
    public static function present(array $post): array
    {
        return [
            'url' => $post['url'],
            'text' => $post['text'],
            'image' => $post['image_path'] ? GalleryImage::mediaUrl($post['image_path']) : null,
            'video' => $post['video'],
            'views' => $post['views'],
            'date' => $post['date'],
        ];
    }

    private function isTelegramCdn(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return str_starts_with($url, 'https://') && (str_ends_with($host, '.telesco.pe') || str_ends_with($host, 'telegram.org') || $host === 't.me');
    }

    private function text(?\DOMNode $node): ?string
    {
        $t = $node ? trim(preg_replace('/\s+/u', ' ', $node->textContent)) : '';

        return $t !== '' ? $t : null;
    }

    /** HTML поста → обычный текст с переносами строк. */
    private function richText(string $html): ?string
    {
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace("/[ \t]+/u", ' ', preg_replace("/\n{3,}/", "\n\n", $text)));

        return $text !== '' ? $text : null;
    }
}
