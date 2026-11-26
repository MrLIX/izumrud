<?php

namespace App\Services;

use GeoIp2\Database\Reader;
use Illuminate\Http\Request;
use Throwable;

/**
 * Выбор языка для посетителя, пришедшего на "/":
 *   1) явный выбор (cookie locale) — всегда важнее;
 *   2) страна: Узбекистан → uz, СНГ → ru, остальной мир → en;
 *   3) если страну определить нельзя — заголовок Accept-Language браузера;
 *   4) иначе основной язык (uz).
 * Страна берётся из заголовка CDN (Cloudflare CF-IPCountry и т.п.) либо из офлайн-базы GeoLite2.
 */
class LocaleResolver
{
    public function resolve(Request $request): string
    {
        $locales = config('izumrud.locales');

        $cookie = $request->cookie('locale');
        if (is_string($cookie) && in_array($cookie, $locales, true)) {
            return $cookie;
        }

        $country = $this->country($request);
        if ($country) {
            return $this->localeForCountry($country);
        }

        return $this->fromAcceptLanguage($request) ?? config('izumrud.default_locale');
    }

    public function localeForCountry(string $country): string
    {
        $country = strtoupper($country);

        if ($country === 'UZ') {
            return 'uz';
        }

        if (in_array($country, config('izumrud.geo.cis_countries'), true)) {
            return 'ru';
        }

        return 'en';
    }

    public function country(Request $request): ?string
    {
        foreach (config('izumrud.geo.country_headers') as $header) {
            $value = strtoupper(trim((string) $request->headers->get($header)));
            // XX / T1 (Tor) — Cloudflare не знает страну.
            if (preg_match('/^[A-Z]{2}$/', $value) && ! in_array($value, ['XX', 'T1'], true)) {
                return $value;
            }
        }

        $db = config('izumrud.geo.geolite_db');
        if ($db && is_file($db) && ($ip = $request->ip())) {
            try {
                return (new Reader($db))->country($ip)->country->isoCode;
            } catch (Throwable) {
                return null; // локальный/неизвестный IP
            }
        }

        return null;
    }

    private function fromAcceptLanguage(Request $request): ?string
    {
        foreach ($request->getLanguages() as $lang) {
            $primary = strtolower(substr($lang, 0, 2));
            if ($primary === 'uz') {
                return 'uz';
            }
            if (in_array($primary, ['ru', 'kk', 'ky', 'tg', 'be', 'hy', 'az', 'uk'], true)) {
                return 'ru';
            }
            if ($primary === 'en') {
                return 'en';
            }
        }

        return $request->getLanguages() ? 'en' : null;
    }
}
