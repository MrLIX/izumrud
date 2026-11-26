{{-- Карточка профиля Instagram (лента появится после подключения официального API) --}}
<a href="{{ $igUrl }}" target="_blank" rel="noopener" data-track="instagram_click"
   @class(['reveal group relative flex overflow-hidden rounded-[2rem] p-8 text-white sm:p-10', 'flex-col justify-between gap-10' => empty($wide), 'flex-col gap-6 sm:flex-row sm:items-center sm:justify-between' => ! empty($wide)])
   style="background: linear-gradient(130deg, #4f5bd5 0%, #962fbf 30%, #d62976 60%, #fa7e1e 85%, #feda75 100%)">
    <span class="flex items-center gap-4">
        <span class="grid size-14 shrink-0 place-items-center rounded-full bg-white/20 ring-1 ring-white/40 backdrop-blur-sm"><x-icon name="instagram" class="size-7" /></span>
        <span>
            <span class="block font-display text-[1.7rem] leading-tight">{{ $igHandle }}</span>
            <span class="mt-1 block max-w-md text-white/90">{{ __('site.social.instagram_text') }}</span>
        </span>
    </span>
    <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white px-6 py-3 text-[0.95rem] font-semibold text-[#962fbf] transition group-hover:bg-white/90">{{ __('site.social.instagram_cta') }} <x-icon name="external" class="size-4" /></span>
</a>
