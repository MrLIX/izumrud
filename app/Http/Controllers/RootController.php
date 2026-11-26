<?php

namespace App\Http\Controllers;

use App\Services\LocaleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "/" — языковой редирект: явный выбор (cookie) → страна посетителя → язык браузера → uz.
 * 302 + Vary, чтобы кеши/CDN не отдавали один вариант всем. Все языковые версии
 * индексируются отдельно через hreflang, "/" указан как x-default.
 */
class RootController extends Controller
{
    public function __invoke(Request $request, LocaleResolver $resolver): RedirectResponse
    {
        $locale = $resolver->resolve($request);
        $query = $request->getQueryString();

        return redirect()->to(route('site.home', ['locale' => $locale]).($query ? '?'.$query : ''), 302)
            ->header('Vary', 'Accept-Language, Cookie, CF-IPCountry')
            ->header('Cache-Control', 'private, no-cache');
    }
}
