<?php

namespace App\Http\Controllers;

use App\Services\LocaleResolver;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Страница ссылок для профиля Instagram: сайт, телефон, Telegram, карты, Bronla.
 * "/links" открывается сразу (без редиректа) на языке посетителя, "/{locale}/links" — на выбранном.
 */
class LinksController extends Controller
{
    public function auto(Request $request, LocaleResolver $resolver): Response
    {
        app()->setLocale($resolver->resolve($request));

        return $this->page()
            ->header('Vary', 'Accept-Language, Cookie, CF-IPCountry')
            ->header('Cache-Control', 'private, no-cache');
    }

    public function show(): Response
    {
        return $this->page();
    }

    private function page(): Response
    {
        $locale = app()->getLocale();

        return response()->view('site.links', [
            'locale' => $locale,
            'links' => $this->links($locale),
        ]);
    }

    /**
     * Кнопки по порядку. Ссылка без адреса (пустое значение в конфигурации) не показывается.
     *
     * @return list<array{key: string, url: string, text: string}>
     */
    private function links(string $locale): array
    {
        $handle = static fn (?string $url): string => '@'.trim((string) parse_url((string) $url, PHP_URL_PATH), '/');

        $links = [
            ['key' => 'site', 'url' => route('site.home', ['locale' => $locale]), 'text' => __('site.links.items.site.text')],
            ['key' => 'phone', 'url' => 'tel:'.Site::phone(), 'text' => Site::phoneDisplay()],
            ['key' => 'telegram_admin', 'url' => Site::telegramUrl(), 'text' => __('site.links.items.telegram_admin.text')],
            ['key' => 'instagram', 'url' => Site::instagramUrl(), 'text' => $handle(Site::instagramUrl())],
            ['key' => 'telegram_channel', 'url' => Site::telegramChannelUrl(), 'text' => __('site.links.items.telegram_channel.text')],
            ['key' => 'yandex', 'url' => Site::mapUrl(), 'text' => __('site.links.items.yandex.text')],
            ['key' => 'google', 'url' => Site::googleMapsUrl(), 'text' => __('site.links.items.google.text')],
            ['key' => 'bronla', 'url' => Site::bronlaUrl(), 'text' => __('site.links.items.bronla.text')],
        ];

        return array_values(array_filter($links, static fn (array $link): bool => filled($link['url'])));
    }
}
