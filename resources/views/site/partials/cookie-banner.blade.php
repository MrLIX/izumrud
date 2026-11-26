@php $a = config('izumrud.analytics'); @endphp
@if ($a['ga4'] || $a['yandex_metrika'] || $a['meta_pixel'])
    <div x-data="cookieConsent" x-cloak x-show="show" x-transition.opacity
         class="fixed inset-x-3 bottom-24 z-50 mx-auto max-w-xl rounded-3xl bg-forest p-5 text-cream shadow-2xl on-dark md:bottom-6"
         role="region" aria-label="Cookies">
        <p class="text-sm leading-relaxed text-cream/85">{{ __('site.cookies.text') }}
            <a href="{{ route('site.privacy') }}" class="underline underline-offset-4">{{ __('site.footer.privacy') }}</a></p>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="btn-light min-h-10 px-5 text-sm" @click="accept()">{{ __('site.cookies.accept') }}</button>
            <button type="button" class="btn-ghost min-h-10 px-5 text-sm" @click="decline()">{{ __('site.cookies.decline') }}</button>
        </div>
    </div>
@endif
