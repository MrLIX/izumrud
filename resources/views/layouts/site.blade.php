@php
    use App\Support\Site;
    $locale = app()->getLocale();
    $meta = config("izumrud.locale_meta.$locale");
    $newYear = (bool) config('izumrud.season.new_year');
    $title = $title ?? __($newYear ? 'site.meta.title_ny' : 'site.meta.title');
    $description = $description ?? __($newYear ? 'site.meta.description_ny' : 'site.meta.description');
    $canonical = $canonical ?? url()->current();
    $ogImage = Site::media(config('izumrud.media.og_image')) ?? Site::media(config('izumrud.media.hero.photo'));
    $isHome = $isHome ?? false;
    $ogPath = $ogImage ? public_path(ltrim((string) parse_url($ogImage, PHP_URL_PATH), '/')) : null;
    $ogSize = $ogPath && is_file($ogPath) ? @getimagesize($ogPath) : null;
    $geo = Site::coordinates();
    $heroPhoto = $isHome ? Site::media(config('izumrud.media.hero.photo')) : null;
    $heroPhotoMobile = $isHome ? (Site::media(config('izumrud.media.hero.photo_mobile')) ?? $heroPhoto) : null;
    $analytics = config('izumrud.analytics');
    $maxNights = (int) config('izumrud.booking.max_nights');
    $jsConfig = [
        'locale' => $locale,
        'api' => url('/api'),
        'timezone' => config('app.timezone'),
        'maxNights' => $maxNights,
        'maxDaysAhead' => (int) config('izumrud.booking.max_days_ahead'),
        'holidays' => $newYear ? [config('izumrud.season.holidays_from'), config('izumrud.season.holidays_to')] : null,
        'analytics' => [
            'ga4' => $analytics['ga4'],
            'ym' => $analytics['yandex_metrika'],
            'pixel' => $analytics['meta_pixel'],
        ],
        'i18n' => [
            'nights' => collect(range(1, $maxNights))->mapWithKeys(fn ($n) => [$n => trans_choice('site.booking.nights', $n, ['count' => $n])]),
            'errors' => __('site.errors'),
            'counter' => __('site.gallery.lightbox.counter'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $meta['html'] }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach (Site::alternates() as $hreflang => $href)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
    @endforeach
    @unless (app()->environment('production'))
        <meta name="robots" content="noindex, nofollow">
    @endunless

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Izumrud">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $meta['og'] }}">
    @foreach (Site::locales() as $l)
        @if ($l !== $locale)<meta property="og:locale:alternate" content="{{ config("izumrud.locale_meta.$l.og") }}">@endif
    @endforeach
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        @if ($ogSize)
            <meta property="og:image:width" content="{{ $ogSize[0] }}">
            <meta property="og:image:height" content="{{ $ogSize[1] }}">
        @endif
        <meta property="og:image:alt" content="{{ __('site.meta.og_alt') }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @else
        <meta name="twitter:card" content="summary">
    @endif

    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">

    {{-- Гео-метки: помогают Яндексу и картам привязать сайт к Акташу --}}
    <meta name="geo.region" content="UZ-TO">
    <meta name="geo.placename" content="Oqtosh">
    @if ($geo)
        <meta name="geo.position" content="{{ $geo['lat'] }};{{ $geo['lon'] }}">
        <meta name="ICBM" content="{{ $geo['lat'] }}, {{ $geo['lon'] }}">
    @endif

    @if ($analytics['google_site_verification'])<meta name="google-site-verification" content="{{ $analytics['google_site_verification'] }}">@endif
    @if ($analytics['yandex_verification'])<meta name="yandex-verification" content="{{ $analytics['yandex_verification'] }}">@endif

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0B2A22">

    @if ($heroPhoto)
        {{-- Главное фото первого экрана грузим сразу: это самый крупный элемент страницы (LCP) --}}
        @if ($heroPhotoMobile !== $heroPhoto)
            <link rel="preload" as="image" href="{{ $heroPhotoMobile }}" media="(max-width: 767px)" fetchpriority="high">
            <link rel="preload" as="image" href="{{ $heroPhoto }}" media="(min-width: 768px)" fetchpriority="high">
        @else
            <link rel="preload" as="image" href="{{ $heroPhoto }}" fetchpriority="high">
        @endif
    @endif

    <script>document.documentElement.classList.replace('no-js','js');if(matchMedia('(prefers-reduced-motion: reduce)').matches)document.documentElement.classList.add('reduced-motion');window.IZ={!! json_encode($jsConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('site.partials.jsonld')
</head>
<body class="min-h-dvh" @if ($isHome) data-home @endif>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-cream focus:px-5 focus:py-3 focus:text-emerald">{{ __('site.nav.skip_to_content') }}</a>

    @include('site.partials.header', ['isHome' => $isHome])

    <main id="main">
        @yield('content')
    </main>

    @include('site.partials.footer')
    @include('site.partials.mobile-bar')
    @include('site.partials.cookie-banner')
</body>
</html>
