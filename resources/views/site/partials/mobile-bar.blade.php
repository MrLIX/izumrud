@php use App\Support\Site; @endphp
{{-- Нижняя панель на мобильных: Позвонить / Telegram / Забронировать --}}
<div x-data="mobileBar" x-show="visible" x-transition.opacity.duration.300ms
     class="fixed inset-x-0 bottom-0 z-40 border-t border-emerald/10 bg-cream/95 px-3 pt-2 backdrop-blur-md safe-bottom md:hidden">
    <nav class="grid grid-cols-[1fr_1fr_1.6fr] gap-2" aria-label="{{ __('site.nav.contacts') }}">
        <a href="tel:{{ Site::phone() }}" data-track="phone_click" class="flex min-h-12 flex-col items-center justify-center rounded-2xl text-[0.72rem] font-semibold text-emerald active:bg-beige">
            <x-icon name="phone" class="mb-0.5 size-5" />{{ __('site.mobile_bar.call') }}
        </a>
        <a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="flex min-h-12 flex-col items-center justify-center rounded-2xl text-[0.72rem] font-semibold text-emerald active:bg-beige">
            <x-icon name="telegram" class="mb-0.5 size-5" />{{ __('site.mobile_bar.telegram') }}
        </a>
        <a href="{{ request()->routeIs('site.home') ? '' : route('site.home') }}#booking" data-track="booking_click" class="flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-emerald text-sm font-semibold text-cream active:bg-forest">
            <x-icon name="calendar" class="size-5" />{{ __('site.mobile_bar.book') }}
        </a>
    </nav>
</div>
