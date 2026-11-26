@php use App\Support\Site; @endphp
<section id="about" class="py-24 sm:py-32" aria-labelledby="about-title">
    <div class="container-x grid items-center gap-14 lg:grid-cols-[1.05fr_1fr] lg:gap-20">
        <div class="reveal">
            <p class="eyebrow">{{ __('site.about.eyebrow') }}</p>
            <h2 id="about-title" class="h2 mt-5 text-emerald">{{ __('site.about.h2') }}</h2>
            <p class="lead mt-7">{{ __('site.about.text') }}</p>
        </div>
        <div class="reveal relative">
            <x-media :src="Site::section('about')" :alt="__('site.meta.og_alt')" icon="leaf" class="aspect-[4/5] sm:aspect-[5/4] lg:aspect-[4/5]" />
            <div class="absolute -bottom-6 -left-4 hidden rounded-3xl bg-emerald px-6 py-5 text-cream shadow-xl sm:block lg:-left-10">
                <p class="font-display text-2xl italic">{{ __('site.hero.slogan') }}</p>
            </div>
        </div>
    </div>

    <div class="container-x mt-20">
        <dl class="reveal grid grid-cols-2 gap-px overflow-hidden rounded-[1.75rem] bg-emerald/10 sm:grid-cols-3 lg:grid-cols-5">
            @foreach (__('site.about.stats') as $stat)
                <div @class(['flex flex-col-reverse bg-cream px-6 py-8', 'col-span-2 sm:col-span-1' => $loop->last])>
                    <dt class="mt-2 text-sm font-medium uppercase tracking-[0.14em] text-ink/60">{{ $stat['label'] }}</dt>
                    <dd class="font-display text-5xl leading-none text-emerald">{{ $stat['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
