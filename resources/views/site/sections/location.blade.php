@php
    use App\Support\Site;
    $coords = Site::coordinates();
    $address = Site::address(app()->getLocale());
    $mapKey = config('izumrud.yandex_maps.api_key');
    $ymLang = ['ru' => 'ru_RU', 'uz' => 'uz_UZ', 'en' => 'en_US'][app()->getLocale()] ?? 'ru_RU';
@endphp
<section id="location" class="on-dark bg-forest py-24 text-cream sm:py-32" aria-labelledby="location-title">
    <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.3fr] lg:gap-16">
        <div class="reveal flex flex-col">
            <p class="eyebrow text-beige/80">{{ __('site.location.eyebrow') }}</p>
            <h2 id="location-title" class="h2 mt-5">{{ __('site.location.h2') }}</h2>
            <address class="mt-8 flex items-start gap-3 not-italic text-lg text-cream/85">
                <x-icon name="map" class="mt-1 size-5 shrink-0 text-beige" />
                <span>{{ __('site.location.region') }}@if ($address)<br><span class="text-cream">{{ $address }}</span>@endif</span>
            </address>
            @unless ($coords)
                <p class="mt-4 text-cream/65">{{ __('site.location.address_pending') }}</p>
            @endunless
            <div class="mt-10 flex flex-wrap gap-3">
                @if ($coords)
                    <a href="{{ Site::routeUrl() }}" target="_blank" rel="noopener" data-track="directions_click" class="btn-light"><x-icon name="route" class="size-4" />{{ __('site.location.route') }}</a>
                    <a href="{{ Site::mapUrl() }}" target="_blank" rel="noopener" data-track="directions_click" class="btn-ghost text-cream">{{ __('site.location.open_yandex') }} <x-icon name="external" class="size-4" /></a>
                @endif
                <a href="tel:{{ Site::phone() }}" data-track="phone_click" class="{{ $coords ? 'btn-ghost text-cream' : 'btn-light' }}"><x-icon name="phone" class="size-4" />{{ __('site.location.call') }}</a>
            </div>
        </div>

        <div class="reveal">
            @if ($coords && $mapKey)
                {{-- Интерактивная карта загружается отложенно, при приближении к блоку --}}
                <div x-data="yandexMap({ lat: {{ $coords['lat'] }}, lon: {{ $coords['lon'] }}, key: @js($mapKey), lang: '{{ $ymLang }}' })"
                     class="relative aspect-[4/3] overflow-hidden rounded-[2rem] bg-emerald ring-1 ring-cream/10 lg:aspect-auto lg:h-full lg:min-h-[28rem]">
                    <div x-ref="map" class="ymap-muted absolute inset-0" role="region" aria-label="{{ __('site.location.map_label') }}"></div>
                    <div x-show="state !== 'ready'" class="absolute inset-0 grid place-items-center p-6 text-center">
                        <div>
                            <x-icon name="map" class="mx-auto size-10 text-beige/60" />
                            <p x-show="state === 'error'" x-cloak class="mt-4 text-cream/75">{{ __('site.location.map_error') }}</p>
                        </div>
                    </div>
                </div>
            @elseif ($coords)
                {{-- Без API-ключа: встраиваемая карта Яндекса, грузится только при прокрутке до блока --}}
                <div class="relative aspect-[4/3] overflow-hidden rounded-[2rem] bg-emerald ring-1 ring-cream/10 lg:aspect-auto lg:h-full lg:min-h-[28rem]">
                    <iframe src="{{ Site::mapWidgetUrl() }}" title="{{ __('site.location.map_label') }}" class="absolute inset-0 size-full border-0"
                            loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            @else
                <div class="relative grid aspect-[4/3] place-items-center overflow-hidden rounded-[2rem] bg-emerald ring-1 ring-cream/10 lg:aspect-auto lg:h-full lg:min-h-[28rem]">
                    <div class="hero-pattern opacity-70" aria-hidden="true"></div>
                    <div class="relative text-center">
                        <svg class="mx-auto size-16 text-beige" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M16 2.5 27 12 16 29.5 5 12Z" stroke="currentColor" stroke-width="1.2"/><path d="M5 12h22M16 2.5 11 12l5 17.5L21 12Z" stroke="currentColor" stroke-width="1" opacity=".7"/></svg>
                        <p class="mt-5 font-display text-3xl">Izumrud</p>
                        <p class="mt-1 text-cream/70">{{ __('site.location.region') }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
