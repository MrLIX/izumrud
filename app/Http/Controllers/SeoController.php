<?php

namespace App\Http\Controllers;

use App\Support\Site;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $pages = ['site.home' => '1.0', 'site.rules' => '0.4', 'site.privacy' => '0.2'];
        $xml = view('seo.sitemap', ['pages' => $pages, 'locales' => Site::locales()])->render();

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
