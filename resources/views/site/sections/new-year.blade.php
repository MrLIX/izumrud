@php
    use App\Support\Site;
    use Illuminate\Support\Carbon;
    // Carbon 'uz' — кириллица; на сайте узбекский латиницей.
    $locale = app()->getLocale() === 'uz' ? 'uz_Latn' : app()->getLocale();
    // По-узбекски дату пишут «28-dekabr», месяц строчными.
    $date = fn (string $d) => $locale === 'uz_Latn'
        ? mb_strtolower(Carbon::parse($d)->locale($locale)->translatedFormat('j-F'))
        : Carbon::parse($d)->locale($locale)->translatedFormat('j F');
    $from = $date(config('izumrud.season.holidays_from'));
    $to = $date(config('izumrud.season.holidays_to'));
    $icons = ['pool', 'flame', 'users', 'mic'];
@endphp
<section id="new-year" class="festive-bg on-dark relative overflow-hidden pb-36 pt-24 text-cream sm:pb-44 sm:pt-32" aria-labelledby="new-year-title">
    <div class="container-x grid items-center gap-14 lg:grid-cols-[1.05fr_1fr] lg:gap-20">
        <div class="reveal">
            <p class="eyebrow">{{ __('site.new_year.eyebrow') }}</p>
            <h2 id="new-year-title" class="h2 mt-5">{{ __('site.new_year.h2') }}</h2>
            <p class="mt-6 max-w-xl text-[1.05rem] leading-relaxed text-cream/85 sm:text-lg">{{ __('site.new_year.text') }}</p>

            <ul class="mt-10 grid gap-3 sm:grid-cols-2">
                @foreach (__('site.new_year.items') as $i => $item)
                    <li class="festive-card">
                        <span class="festive-card-icon"><x-icon :name="$icons[$i] ?? 'snow'" class="size-5" /></span>
                        <span>
                            <span class="block font-semibold text-cream">{{ $item['title'] }}</span>
                            <span class="mt-1 block text-sm leading-relaxed text-cream/70">{{ $item['text'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-4">
                <a href="#booking" data-track="booking_click" class="btn-gold">{{ __('site.new_year.cta') }} <x-icon name="arrow" class="size-4" /></a>
                <p class="max-w-xs text-sm text-cream/70">{{ __('site.new_year.hurry') }}</p>
            </div>
        </div>

        <div class="reveal relative">
            <div class="gold-frame">
                <x-media :src="Site::section('new_year')" :alt="__('site.new_year.photo_alt')" icon="sofa" class="aspect-[4/5] rounded-[1.6rem] sm:aspect-[5/4] lg:aspect-[4/5]" />
            </div>
            {{-- Даты каникул --}}
            <div class="absolute -bottom-8 left-4 right-4 flex items-center gap-4 rounded-3xl bg-cream px-5 py-4 text-emerald shadow-2xl sm:left-auto sm:right-8 sm:max-w-sm lg:-left-10 lg:right-auto">
                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-berry text-cream"><x-icon name="calendar" class="size-5" /></span>
                <span>
                    <span class="block text-[0.72rem] font-bold uppercase tracking-[0.18em] text-berry">{{ __('site.new_year.dates_label') }}</span>
                    <span class="mt-0.5 block font-display text-[1.35rem] font-semibold leading-tight">{{ $from }} — {{ $to }}</span>
                </span>
            </div>
        </div>
    </div>

    <svg class="snow-drift" viewBox="0 0 1440 70" preserveAspectRatio="none" aria-hidden="true">
        <path fill="currentColor" d="M0 42c90-18 170-26 260-14s150 30 250 22 170-34 290-30 190 30 300 26 210-28 340-14V70H0Z" />
        <path fill="currentColor" opacity=".55" d="M0 30c120 6 220 26 360 18s230-30 360-26 210 28 340 24 250-20 380-12v36H0Z" />
    </svg>
</section>
