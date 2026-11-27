<?php

namespace App\Http\Controllers;

use App\Support\Site;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $pages = ['site.home' => '1.0', 'site.rules' => '0.4', 'site.privacy' => '0.2'];

        // Фото и видео главной страницы — для поиска по картинкам и видео.
        $inSeason = fn ($p) => config('izumrud.season.new_year')
            ? ! ($p['hide_on_new_year'] ?? false)
            : $p['category'] !== 'new_year';
        $images = collect(config('izumrud.gallery.fallback'))
            ->filter($inSeason)
            ->pluck('slug')
            ->filter(fn ($slug) => is_file(public_path("media/photos/{$slug}-1600.webp")))
            ->values();
        $videos = collect(config('izumrud.gallery.videos'))
            ->filter($inSeason)
            ->map(fn ($v) => [
                'slug' => $v['slug'],
                'src' => $v['src'] ?? "media/videos/{$v['slug']}.mp4",
                'poster' => $v['poster'] ?? "media/videos/{$v['slug']}-poster.webp",
            ])
            ->filter(fn ($v) => is_file(public_path($v['src'])))
            ->values();

        // Дата обновления — по последней сборке сайта.
        $manifest = public_path('build/manifest.json');
        $lastmod = date('Y-m-d', is_file($manifest) ? filemtime($manifest) : time());

        $xml = view('seo.sitemap', ['pages' => $pages, 'locales' => Site::locales(), 'images' => $images, 'videos' => $videos, 'lastmod' => $lastmod])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /api/', 'Allow: /', '', 'Sitemap: '.url('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
