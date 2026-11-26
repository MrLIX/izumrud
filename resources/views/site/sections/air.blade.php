@php
    use App\Support\Site;
    $icons = ['wind', 'sun', 'leaf'];
@endphp
<section id="air" class="relative overflow-hidden py-24 sm:py-32" aria-labelledby="air-title">
    {{-- Мягкое «солнце» на фоне: Куёш в переводе — солнце --}}
    <div class="pointer-events-none absolute -right-40 -top-40 size-[34rem] rounded-full bg-[radial-gradient(circle,rgb(243_220_154/0.55),rgb(243_220_154/0)_68%)]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-48 -left-40 size-[30rem] rounded-full bg-[radial-gradient(circle,rgb(234_242_240/1),rgb(234_242_240/0)_70%)]" aria-hidden="true"></div>

    <div class="container-x relative grid items-center gap-14 lg:grid-cols-[1fr_1.05fr] lg:gap-20">
        <div class="reveal relative max-lg:order-2">
            <x-media :src="Site::section('air')" :alt="__('site.air.photo_alt')" icon="sun" class="aspect-[4/3] shadow-[0_40px_80px_-40px_rgb(11_42_34/0.45)]" />
            <div class="absolute -top-6 right-6 flex items-center gap-3 rounded-full bg-white px-5 py-3 shadow-xl ring-1 ring-gold/30">
                <x-icon name="sun" class="size-6 text-gold" />
                <span class="text-sm font-semibold text-emerald">{{ __('site.air.badge') }}</span>
            </div>
        </div>

        <div class="reveal">
            <p class="eyebrow">{{ __('site.air.eyebrow') }}</p>
            <h2 id="air-title" class="h2 mt-5 text-emerald">{{ __('site.air.h2') }}</h2>
            <p class="lead mt-6">{{ __('site.air.text') }}</p>
            <ul class="mt-9 grid gap-3 sm:grid-cols-3">
                @foreach (__('site.air.points') as $i => $point)
                    <li class="flex flex-col gap-3 rounded-2xl bg-ice px-5 py-5">
                        <x-icon :name="$icons[$i] ?? 'leaf'" class="size-6 text-emerald" />
                        <span class="text-[0.95rem] font-semibold leading-snug text-emerald">{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
