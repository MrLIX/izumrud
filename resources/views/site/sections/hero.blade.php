@php
    use App\Support\Site;
    $hero = config('izumrud.media.hero');
    $photo = Site::media($hero['photo']);
    $photoMobile = Site::media($hero['photo_mobile']) ?? $photo;
    $ny = (bool) config('izumrud.season.new_year');

    // Ближайший Новый год по времени Ташкента; отсчёт показываем только в последние 60 дней.
    $now = now(config('app.timezone'));
    $newYear = $now->copy()->startOfYear()->addYear();
    $showCountdown = $ny && $now->diffInDays($newYear) <= 60;

@endphp
<section id="top" class="hero on-dark bg-forest text-cream" aria-labelledby="hero-title"
         x-data="hero({{ $showCountdown ? "'".$newYear->toIso8601String()."'" : 'null' }})">
    @if ($photo)
        <picture>
            @if ($photoMobile !== $photo)<source media="(max-width: 767px)" srcset="{{ $photoMobile }}">@endif
            <img src="{{ $photo }}" alt="{{ __('site.meta.og_alt') }}" class="hero-photo" fetchpriority="high" decoding="async">
        </picture>
    @else
        <div class="hero-pattern -z-10" aria-hidden="true"></div>
    @endif
    <div class="hero-shade" aria-hidden="true"></div>

    @if ($ny)
        <canvas x-ref="snow" class="snow-canvas" aria-hidden="true"></canvas>
    @endif

    <div class="container-x relative z-10 flex w-full flex-col justify-end pb-24 pt-36 sm:pb-20 lg:pb-16">
        <div class="grid items-end gap-10 lg:grid-cols-[minmax(0,1fr)_auto]">
            <div class="max-w-[46rem]">
                @if ($ny)
                    <p class="inline-flex items-center gap-2 rounded-full bg-forest/45 px-4 py-2 text-[0.78rem] font-bold uppercase tracking-[0.18em] text-gold-light ring-1 ring-gold/50 backdrop-blur-md">
                        <x-icon name="snow" class="size-4" />{{ __('site.hero.ny.badge', ['year' => $newYear->year]) }}
                    </p>
                    <h1 id="hero-title" class="hero-title mt-6 text-[2.6rem] leading-[1.04] sm:text-6xl lg:text-[4.4rem]">{{ __('site.hero.ny.h1') }}</h1>
                    <p class="mt-6 max-w-xl text-[1.05rem] leading-relaxed text-cream/90 sm:text-lg">{{ __('site.hero.ny.text') }}</p>
                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        <a href="#booking" data-track="booking_click" class="btn-gold">{{ __('site.hero.ny.cta') }} <x-icon name="arrow" class="size-4" /></a>
                        <a href="#new-year" class="btn-ghost text-cream backdrop-blur-sm">{{ __('site.hero.ny.cta_secondary') }}</a>
                    </div>
                @else
                    <p class="text-[0.8rem] font-bold uppercase tracking-[0.28em] text-cream">{{ __('site.hero.eyebrow') }}</p>
                    <h1 id="hero-title" class="hero-title mt-5 text-[2.6rem] leading-[1.04] sm:text-6xl lg:text-[4.4rem]">{{ __('site.hero.h1') }}</h1>
                    <p class="mt-5 font-display text-2xl italic text-cream sm:text-3xl">{{ __('site.hero.slogan') }}</p>
                    <p class="mt-5 max-w-xl text-[1.05rem] leading-relaxed text-cream/90 sm:text-lg">{{ __('site.hero.description') }}</p>
                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        <a href="#booking" data-track="booking_click" class="btn-gold">{{ __('site.hero.cta') }} <x-icon name="arrow" class="size-4" /></a>
                        <a href="#about" class="btn-ghost text-cream backdrop-blur-sm">{{ __('site.hero.cta_secondary') }}</a>
                    </div>
                @endif
                <p class="mt-7 inline-flex items-center gap-2 text-sm font-medium text-cream/85">
                    <x-icon name="heart" class="size-4 text-gold-light" /> {{ __('site.hero.badge') }}
                </p>
            </div>

            @if ($showCountdown)
                {{-- Отсчёт: в HTML сразу есть дни, JS дотикивает часы/минуты/секунды --}}
                <div class="max-lg:hidden" role="timer" aria-live="off">
                    <p class="mb-3 text-right text-xs font-bold uppercase tracking-[0.2em] text-cream/80">{{ __('site.hero.ny.countdown') }}</p>
                    <div class="flex gap-2">
                        @foreach (['d' => 'days', 'h' => 'hours', 'm' => 'minutes', 's' => 'seconds'] as $k => $label)
                            <div class="countdown-cell">
                                <b x-text="left.{{ $k }}">{{ $k === 'd' ? (int) $now->diffInDays($newYear) : '00' }}</b>
                                <span>{{ __("site.hero.ny.$label") }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
