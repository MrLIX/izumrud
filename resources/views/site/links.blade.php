@php
    use App\Support\Site;
    $meta = config("izumrud.locale_meta.$locale");
    $title = __('site.links.title');
    $description = __('site.links.description');
    $cover = Site::media(config('izumrud.media.hero.photo_mobile')) ?? Site::media(config('izumrud.media.hero.photo'));
    $ogImage = Site::media(config('izumrud.media.og_image')) ?? $cover;
@endphp
{{-- Страница ссылок для профиля Instagram: открывается в телефоне, поэтому без шапки, скриптов и лишних запросов. --}}
<!DOCTYPE html>
<html lang="{{ $meta['html'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ route('site.links', ['locale' => $locale]) }}">
    <meta name="robots" content="noindex, follow">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Izumrud">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ route('links') }}">
    <meta property="og:locale" content="{{ $meta['og'] }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0B2A22">
    @if ($cover)<link rel="preload" as="image" href="{{ $cover }}" fetchpriority="high">@endif

    @vite(['resources/css/app.css'])
    <style>
        @keyframes links-rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        .links-rise { animation: links-rise .7s var(--ease-soft) both; }
    </style>
</head>
<body class="on-dark min-h-dvh bg-forest text-cream">
    <div class="relative mx-auto flex min-h-dvh w-full max-w-md flex-col px-5 safe-bottom">
        {{-- Фото дачи растворяется в фоне --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 h-72 overflow-hidden" aria-hidden="true">
            @if ($cover)<img src="{{ $cover }}" alt="" class="size-full object-cover" fetchpriority="high" decoding="async">@endif
            <div class="absolute inset-0 bg-linear-to-b from-forest/35 via-forest/60 to-forest"></div>
        </div>

        <nav class="relative flex justify-end gap-1 pt-[max(1rem,env(safe-area-inset-top))]" aria-label="{{ __('site.links.language') }}">
            @foreach (Site::locales() as $l)
                <a href="{{ route('site.links', ['locale' => $l]) }}" hreflang="{{ config("izumrud.locale_meta.$l.html") }}" lang="{{ config("izumrud.locale_meta.$l.html") }}"
                   title="{{ config("izumrud.locale_meta.$l.name") }}" @if ($l === $locale) aria-current="true" @endif
                   class="flex min-h-9 min-w-11 items-center justify-center rounded-full px-3 text-[0.72rem] font-bold tracking-[0.12em] backdrop-blur-md transition {{ $l === $locale ? 'bg-cream text-forest' : 'bg-forest/40 text-cream/85 ring-1 ring-white/15 hover:bg-forest/60' }}">{{ config("izumrud.locale_meta.$l.label") }}</a>
            @endforeach
        </nav>

        <header class="links-rise relative mt-12 flex flex-col items-center text-center">
            <div class="flex size-24 items-center justify-center rounded-full bg-emerald shadow-[0_18px_40px_-12px_rgb(0_0_0/0.7)] ring-2 ring-gold-light/80 ring-offset-4 ring-offset-forest">
                <svg viewBox="0 0 32 32" class="size-14" fill="none" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 5 25 13 16 27 7 13Z" stroke="#f3dc9a" stroke-width="1.4"/>
                    <path d="M7 13h18M16 5l-4 8 4 14 4-14z" stroke="#f3dc9a" stroke-width="1" opacity=".75"/>
                </svg>
            </div>
            <h1 class="mt-5 text-[2.1rem] leading-none">Izumrud</h1>
            <p class="mt-2.5 text-[0.95rem] text-cream/75">{{ __('site.meta.tagline') }}</p>
        </header>

        <main class="relative mt-8">
            <ul class="space-y-3">
                @foreach ($links as $i => $link)
                    @php $featured = $link['key'] === 'site'; @endphp
                    <li class="links-rise" style="animation-delay: {{ 80 + $i * 55 }}ms">
                        <a href="{{ $link['url'] }}" data-link="{{ $link['key'] }}" @unless (in_array($link['key'], ['site', 'phone'], true)) rel="noopener" @endunless
                           class="group flex min-h-[4.5rem] items-center gap-4 rounded-[1.4rem] p-3 pr-4 transition duration-300 ease-(--ease-soft) active:scale-[0.98]
                                  {{ $featured
                                        ? 'bg-linear-to-br from-gold-light via-gold to-[#c4912f] text-forest shadow-[0_14px_34px_-14px_rgb(212_168_69/0.8)] hover:brightness-105'
                                        : 'bg-white/[0.07] ring-1 ring-white/12 backdrop-blur-md hover:bg-white/[0.13] hover:ring-white/25' }}">
                            <x-brand :name="$link['key']" class="size-12 shrink-0 rounded-[13px] shadow-[0_6px_14px_-6px_rgb(0_0_0/0.55)]" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[1.02rem] font-semibold leading-snug">{{ __("site.links.items.{$link['key']}.title") }}</span>
                                <span class="mt-0.5 block truncate text-[0.82rem] {{ $featured ? 'text-forest/75' : 'text-cream/60' }}">{{ $link['text'] }}</span>
                            </span>
                            <x-icon name="chevron-right" class="size-5 shrink-0 transition duration-300 group-hover:translate-x-0.5 {{ $featured ? 'text-forest/70' : 'text-cream/45' }}" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </main>

        <footer class="relative mt-auto pb-2 pt-10 text-center text-[0.75rem] text-cream/45">
            © {{ date('Y') }} Izumrud · Oqtosh
        </footer>
    </div>
</body>
</html>
