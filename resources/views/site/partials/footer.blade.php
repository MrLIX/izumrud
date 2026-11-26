@php
    use App\Support\Site;
    $home = request()->routeIs('site.home') ? '' : route('site.home');
    $address = Site::address(app()->getLocale());
@endphp
<footer class="on-dark bg-forest pb-28 pt-20 text-cream md:pb-12">
    <div class="container-x">
        <div class="grid gap-12 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <a href="{{ route('site.home') }}" class="flex items-center gap-2.5" aria-label="Izumrud">
                    <svg class="size-9" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M16 2.5 27 12 16 29.5 5 12Z" stroke="currentColor" stroke-width="1.4"/><path d="M5 12h22M16 2.5 11 12l5 17.5L21 12Z" stroke="currentColor" stroke-width="1.1" opacity=".7"/></svg>
                    <span class="font-display text-3xl tracking-[0.06em]">Izumrud</span>
                </a>
                <p class="mt-4 max-w-xs text-cream/70">{{ __('site.footer.description') }}</p>
                <p class="mt-6 font-display text-2xl italic text-beige/90">{{ __('site.hero.slogan') }}</p>
                @if (config('izumrud.season.new_year'))
                    <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/5 px-4 py-2 text-sm font-semibold text-gold-light ring-1 ring-gold/30"><x-icon name="snow" class="size-4" />{{ __('site.footer.greeting') }}</p>
                @endif
            </div>

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.22em] text-cream/50" style="font-family: var(--font-sans)">{{ __('site.footer.navigation') }}</h2>
                <ul class="mt-5 space-y-3 text-cream/80">
                    @foreach (['about' => 'about', 'house' => 'house', 'gallery' => 'gallery', 'reviews' => 'reviews'] as $k => $a)
                        <li><a href="{{ $home }}#{{ $a }}" class="hover:text-cream">{{ __("site.nav.$k") }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.22em] text-cream/50" style="font-family: var(--font-sans)">{{ __('site.footer.contacts') }}</h2>
                <ul class="mt-5 space-y-3 text-cream/80">
                    <li><a href="tel:{{ Site::phone() }}" data-track="phone_click" class="hover:text-cream">{{ Site::phoneDisplay() }}</a></li>
                    <li><a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="hover:text-cream">Telegram {{ Site::telegramHandle() }}</a></li>
                    @if (Site::instagramUrl())
                        <li><a href="{{ Site::instagramUrl() }}" target="_blank" rel="noopener" data-track="instagram_click" class="hover:text-cream">Instagram</a></li>
                    @endif
                    <li class="text-cream/60">{{ $address ?? __('site.location.region') }}</li>
                </ul>
            </div>

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.22em] text-cream/50" style="font-family: var(--font-sans)">{{ __('site.footer.info') }}</h2>
                <ul class="mt-5 space-y-3 text-cream/80">
                    <li><a href="{{ route('site.rules') }}" class="hover:text-cream">{{ __('site.footer.rules') }}</a></li>
                    <li><a href="{{ route('site.privacy') }}" class="hover:text-cream">{{ __('site.footer.privacy') }}</a></li>
                    <li><a href="{{ $home }}#faq" class="hover:text-cream">FAQ</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-16 flex flex-col gap-4 border-t border-cream/10 pt-8 text-sm text-cream/50 sm:flex-row sm:items-center sm:justify-between">
            <p>{{ __('site.footer.copyright', ['year' => now()->year]) }}</p>
            <div class="flex gap-4">
                @foreach (Site::locales() as $l)
                    <a href="{{ Site::switchUrl($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" data-set-locale="{{ $l }}" class="hover:text-cream">{{ config("izumrud.locale_meta.$l.name") }}</a>
                @endforeach
            </div>
        </div>
    </div>
</footer>
