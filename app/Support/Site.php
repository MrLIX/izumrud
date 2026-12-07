<?php

namespace App\Support;

use App\Models\GalleryImage;
use Illuminate\Support\Facades\Route;

/** Хелперы для шаблонов: локализованные URL, hreflang, медиа из конфигурации, контакты. */
final class Site
{
    public static function locales(): array
    {
        return config('izumrud.locales');
    }

    public static function routePattern(): string
    {
        return implode('|', self::locales());
    }

    /** URL текущей страницы на другом языке (раздел сохраняется). */
    public static function switchUrl(string $locale): string
    {
        $name = Route::currentRouteName();
        if (! $name || ! str_starts_with($name, 'site.')) {
            $name = 'site.home';
        }

        return route($name, ['locale' => $locale]);
    }

    /** @return array<string, string> hreflang => URL */
    public static function alternates(): array
    {
        $out = [];
        foreach (self::locales() as $l) {
            $out[config("izumrud.locale_meta.$l.html")] = self::switchUrl($l);
        }
        $out['x-default'] = url('/');

        return $out;
    }

    /** Путь из конфигурации (относительно public/ или медиа-диска) или абсолютный URL. */
    public static function media(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }
        if (preg_match('#^(https?:)?//#', $path)) {
            return $path;
        }
        if (is_file(public_path(ltrim($path, '/')))) {
            return asset(ltrim($path, '/'));
        }

        return GalleryImage::mediaUrl($path);
    }

    public static function section(string $key): ?string
    {
        return self::media(config("izumrud.media.sections.$key"));
    }

    public static function phone(): string
    {
        return (string) config('izumrud.contacts.phone');
    }

    public static function phoneDisplay(): string
    {
        return Phone::format(self::phone());
    }

    public static function telegramUrl(): string
    {
        return (string) config('izumrud.contacts.telegram_url');
    }

    public static function telegramHandle(): string
    {
        return '@'.ltrim((string) parse_url(self::telegramUrl(), PHP_URL_PATH), '/');
    }

    public static function instagramUrl(): ?string
    {
        $url = config('izumrud.contacts.instagram_url');

        return filled($url) ? $url : null;
    }

    public static function address(string $locale): ?string
    {
        $a = config("izumrud.property.address.$locale") ?: config('izumrud.property.address.ru');

        return filled($a) ? $a : null;
    }

    /** @return array{lat: float, lon: float}|null */
    public static function coordinates(): ?array
    {
        $lat = config('izumrud.property.latitude');
        $lon = config('izumrud.property.longitude');
        if (! is_numeric($lat) || ! is_numeric($lon)) {
            return null;
        }

        return ['lat' => (float) $lat, 'lon' => (float) $lon];
    }

    /** Яндекс Карты: маршрут до точки; начальную точку определяет приложение пользователя. */
    public static function routeUrl(): ?string
    {
        $c = self::coordinates();

        return $c ? "https://yandex.ru/maps/?rtext=~{$c['lat']},{$c['lon']}&rtt=auto" : null;
    }

    public static function mapUrl(): ?string
    {
        $url = config('izumrud.property.map_url');
        if (filled($url)) {
            return $url;
        }
        $c = self::coordinates();

        return $c ? "https://yandex.ru/maps/?pt={$c['lon']},{$c['lat']}&z=15&l=map" : null;
    }

    /** Встраиваемая карта Яндекса (не требует API-ключа). */
    public static function mapWidgetUrl(): ?string
    {
        $c = self::coordinates();
        $lang = ['ru' => 'ru_RU', 'uz' => 'uz_UZ', 'en' => 'en_US'][app()->getLocale()] ?? 'ru_RU';

        return $c ? "https://yandex.uz/map-widget/v1/?ll={$c['lon']},{$c['lat']}&z=15&pt={$c['lon']},{$c['lat']},pm2gnm&lang={$lang}" : null;
    }

    public static function telegramChannel(): ?string
    {
        $c = ltrim((string) config('izumrud.contacts.telegram_channel'), '@');

        return $c !== '' && preg_match('/^[A-Za-z0-9_]{4,64}$/', $c) ? $c : null;
    }

    public static function telegramChannelUrl(): ?string
    {
        $c = self::telegramChannel();

        return $c ? "https://t.me/{$c}" : null;
    }

    public static function googleMapsUrl(): ?string
    {
        $url = config('izumrud.contacts.google_maps_url');

        return filled($url) ? $url : null;
    }

    public static function bronlaUrl(): ?string
    {
        $url = config('izumrud.contacts.bronla_url');

        return filled($url) ? $url : null;
    }

    public static function playstationName(): string
    {
        $model = config('izumrud.property.playstation_model');

        return filled($model) ? 'PlayStation '.preg_replace('/^PS/i', '', $model) : 'PlayStation';
    }
}
