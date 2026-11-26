@php
    use App\Support\Site;
    $home = $isHome ? '' : route('site.home');
    $nav = ['about' => 'about', 'house' => 'house', 'gallery' => 'gallery', 'reviews' => 'reviews', 'contacts' => 'location'];
    if (config('izumrud.season.new_year')) {
        $nav = ['new_year' => 'new-year'] + $nav;
    }
@endphp
<header x-data="siteHeader({{ $isHome ? 'true' : 'false' }})"
        :class="solid ? 'bg-cream/92 text-emerald shadow-[0_1px_0_rgb(18_61_50/0.08)] backdrop-blur-md py-2.5' : 'text-cream py-4 sm:py-5'"
        class="fixed inset-x-0 top-0 z-50 transition-all duration-500 ease-(--ease-soft) {{ $isHome ? 'text-cream py-4 sm:py-5' : 'bg-cream/92 text-emerald backdrop-blur-md py-2.5 shadow-[0_1px_0_rgb(18_61_50/0.08)]' }}">
    <div class="container-x flex items-center justify-between gap-4">
        <a href="{{ route('site.home') }}" class="group flex items-center gap-2.5" aria-label="Izumrud — {{ __('site.nav.home') }}">
            <svg class="size-8 shrink-0" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M16 2.5 27 12 16 29.5 5 12Z" stroke="currentColor" stroke-width="1.4"/><path d="M5 12h22M16 2.5 11 12l5 17.5L21 12Z" stroke="currentColor" stroke-width="1.1" opacity=".7"/></svg>
            <span class="font-display text-[1.6rem] leading-none tracking-[0.06em]">Izumrud</span>
        </a>

        <nav class="hidden items-center gap-5 lg:flex xl:gap-7" aria-label="{{ __('site.nav.menu') }}">
            @foreach ($nav as $key => $anchor)
                <a href="{{ $home }}#{{ $anchor }}" @class(['inline-flex items-center gap-1.5 whitespace-nowrap text-[0.9rem] font-medium transition', 'opacity-85 hover:opacity-100' => $key !== 'new_year', 'font-semibold' => $key === 'new_year'])>
                    @if ($key === 'new_year')<x-icon name="snow" class="size-4 text-gold" />@endif{{ __("site.nav.$key") }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 sm:gap-3">
            <div class="flex items-center rounded-full border border-current/20 p-0.5 text-[0.72rem] font-semibold" role="group" aria-label="{{ __('site.nav.language') }}">
                @foreach (Site::locales() as $l)
                    <a href="{{ Site::switchUrl($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" data-set-locale="{{ $l }}"
                       @class(['rounded-full px-2.5 py-1.5 transition', 'bg-current/15' => $l === app()->getLocale(), 'opacity-65 hover:opacity-100' => $l !== app()->getLocale()])
                       @if ($l === app()->getLocale()) aria-current="true" @endif
                       title="{{ config("izumrud.locale_meta.$l.name") }}">{{ config("izumrud.locale_meta.$l.label") }}</a>
                @endforeach
            </div>
            <a href="{{ $home }}#booking" data-track="booking_click" class="hidden rounded-full px-5 py-2.5 text-sm font-semibold transition sm:inline-flex"
               :class="solid ? 'bg-emerald text-cream hover:bg-forest' : 'bg-gold text-forest hover:bg-gold-light'"
               @class(['bg-emerald text-cream' => ! $isHome, 'bg-gold text-forest' => $isHome])>{{ __('site.nav.book') }}</a>
            <button type="button" class="grid size-11 place-items-center rounded-full border border-current/20 lg:hidden" @click="open = true" :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="{{ __('site.nav.open_menu') }}">
                <x-icon name="menu" class="size-5" />
            </button>
        </div>
    </div>

    {{-- Мобильное меню --}}
    <div id="mobile-menu" x-cloak x-show="open" x-trap.inert.noscroll="open" @keydown.escape.window="open = false"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0"
         class="on-dark fixed inset-0 z-[60] flex flex-col bg-forest text-cream lg:hidden" role="dialog" aria-modal="true" aria-label="{{ __('site.nav.menu') }}">
        <div class="container-x flex items-center justify-between py-4">
            <span class="font-display text-[1.6rem] tracking-[0.06em]">Izumrud</span>
            <button type="button" class="grid size-11 place-items-center rounded-full border border-cream/25" @click="open = false" aria-label="{{ __('site.nav.close_menu') }}">
                <x-icon name="close" class="size-5" />
            </button>
        </div>
        <nav class="container-x mt-6 flex flex-col" aria-label="{{ __('site.nav.menu') }}">
            @foreach ($nav as $key => $anchor)
                <a href="{{ $home }}#{{ $anchor }}" @click="open = false" class="border-b border-cream/10 py-4 font-display text-[2rem] leading-none">{{ __("site.nav.$key") }}</a>
            @endforeach
        </nav>
        <div class="container-x mt-auto grid gap-3 pb-10 safe-bottom">
            <a href="{{ $home }}#booking" @click="open = false" data-track="booking_click" class="btn-light w-full">{{ __('site.nav.book') }}</a>
            <div class="grid grid-cols-2 gap-3">
                <a href="tel:{{ Site::phone() }}" data-track="phone_click" class="btn-ghost text-sm"><x-icon name="phone" class="size-4" />{{ __('site.mobile_bar.call') }}</a>
                <a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="btn-ghost text-sm"><x-icon name="telegram" class="size-4" />Telegram</a>
            </div>
        </div>
    </div>
</header>
