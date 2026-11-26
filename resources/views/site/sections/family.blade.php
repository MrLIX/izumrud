@php
    use App\Support\Site;
    $icons = ['users', 'ring', 'shield', 'nosmoke'];
@endphp
<section id="family" class="bg-beige/60 py-24 sm:py-32" aria-labelledby="family-title">
    <div class="container-x grid items-center gap-14 lg:grid-cols-2 lg:gap-20">
        <x-media :src="Site::section('family')" :alt="__('site.family.h2')" icon="heart" class="reveal aspect-[5/4] max-lg:order-2" />
        <div class="reveal">
            <p class="eyebrow">{{ __('site.family.eyebrow') }}</p>
            <h2 id="family-title" class="h2 mt-5 text-emerald">{{ __('site.family.h2') }}</h2>
            <p class="lead mt-6">{{ __('site.family.text') }}</p>
            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                @foreach (__('site.family.points') as $i => $point)
                    <li class="flex items-start gap-3 rounded-2xl bg-cream px-4 py-4">
                        <x-icon :name="$icons[$i] ?? 'check'" class="mt-0.5 size-5 shrink-0 text-sage" />
                        <span class="text-[0.95rem] font-medium text-emerald">{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('site.rules') }}" class="mt-8 inline-flex items-center gap-2 font-semibold text-emerald underline-offset-4 hover:underline">{{ __('site.family.more') }} <x-icon name="arrow" class="size-4" /></a>
        </div>
    </div>
</section>
