@php
    use App\Support\Site;
    $locale = app()->getLocale();
    $limit = (int) config('izumrud.gallery.home_limit');
    // Новогодние фото и видео — только пока включена новогодняя тема.
    $inSeason = fn ($p) => config('izumrud.season.new_year')
        ? ! ($p['hide_on_new_year'] ?? false)
        : $p['category'] !== 'new_year';
    $photos = $gallery->map(fn ($i) => $i->toPublicArray($locale) + ['type' => 'image'])->values();
    if ($photos->isEmpty()) {
        // В админке пока пусто — показываем фото дачи из public/media/photos.
        $photos = collect(config('izumrud.gallery.fallback'))
            ->filter($inSeason)
            ->filter(fn ($p) => is_file(public_path("media/photos/{$p['slug']}-800.webp")))
            ->values()
            ->map(function ($p, $i) {
                [$w, $h] = getimagesize(public_path("media/photos/{$p['slug']}-800.webp")) ?: [null, null];

                return [
                    'id' => 'f'.$i,
                    'type' => 'image',
                    'category' => $p['category'],
                    'alt' => __('site.gallery.photos.'.$p['slug']).' — '.__('site.schema.alt_suffix'),
                    'src' => asset("media/photos/{$p['slug']}-1600.webp"),
                    'srcset' => asset("media/photos/{$p['slug']}-800.webp").' 800w, '.asset("media/photos/{$p['slug']}-1600.webp").' 1600w',
                    'width' => $w,
                    'height' => $h,
                ];
            });
    }
    $videos = collect(config('izumrud.gallery.videos'))
        ->filter($inSeason)
        ->map(fn ($v) => [
            'id' => 'v-'.$v['slug'],
            'type' => 'video',
            'category' => $v['category'],
            'alt' => __('site.gallery.videos.'.$v['slug']).' — '.__('site.schema.alt_suffix'),
            'src' => asset($v['src'] ?? "media/videos/{$v['slug']}.mp4"),
            'src_mobile' => isset($v['src_mobile']) ? asset($v['src_mobile']) : null,
            'poster' => asset($v['poster'] ?? "media/videos/{$v['slug']}-poster.webp"),
            'autoplay' => $v['autoplay'] ?? true,
            'width' => $v['width'] ?? null,
            'height' => $v['height'] ?? null,
        ])
        ->filter(fn ($v) => is_file(public_path(parse_url($v['src'], PHP_URL_PATH))))
        ->values();
    // Видеоэкскурсия — первой, остальные клипы вперемешку с фото (через каждые три).
    $items = collect();
    $clips = $videos->reject(fn ($v) => ! $v['autoplay']);
    $items = $items->concat($videos->filter(fn ($v) => ! $v['autoplay']));
    foreach ($photos->values() as $i => $photo) {
        $items->push($photo);
        if ($i % 3 === 1 && $clips->isNotEmpty()) {
            $items->push($clips->shift());
        }
    }
    $items = $items->concat($clips)->values();
    $usedCats = $items->pluck('category')->unique();
    $cats = collect(config('izumrud.gallery.categories'))->filter(fn ($c) => $usedCats->contains($c));
@endphp
<section id="gallery" class="py-24 sm:py-32" aria-labelledby="gallery-title"
         x-data="gallery({{ json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) }}, {{ $limit }})">
    <div class="container-x">
        <div class="reveal flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="eyebrow">{{ __('site.gallery.eyebrow') }}</p>
                <h2 id="gallery-title" class="h2 mt-5 text-emerald">{{ __('site.gallery.h2') }}</h2>
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="reveal mt-12 grid gap-4 sm:grid-cols-3">
                @foreach (['territory' => 'leaf', 'pools' => 'pool', 'interior' => 'sofa'] as $c => $icon)
                    <x-media :alt="__('site.gallery.categories.'.$c)" :icon="$icon" :label="__('site.gallery.categories.'.$c)" class="aspect-[4/5]" />
                @endforeach
            </div>
            <p class="mt-6 text-ink/70">{{ __('site.gallery.empty') }}
                <a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="font-semibold text-emerald underline underline-offset-4">Telegram</a></p>
        @else
            @if ($cats->count() > 1)
                <div class="reveal mt-10 flex gap-2 overflow-x-auto scrollbar-none" role="group" aria-label="{{ __('site.gallery.filter_label') }}">
                    @foreach (['all', ...$cats] as $c)
                        <button type="button" class="chip shrink-0" @click="setCategory('{{ $c }}')" :aria-pressed="(category === '{{ $c }}').toString()" aria-pressed="{{ $c === 'all' ? 'true' : 'false' }}">{{ __("site.gallery.categories.$c") }}</button>
                    @endforeach
                </div>
            @endif

            {{-- Masonry. Без JS видны все SSR-фото. --}}
            <ul class="mt-10 columns-2 gap-3 sm:gap-4 lg:columns-3">
                @foreach ($items as $i => $img)
                    <li class="mb-3 break-inside-avoid sm:mb-4" x-show="isVisible({{ $i }})">
                        <button type="button" class="group relative block w-full overflow-hidden rounded-2xl bg-beige" @click="open({{ $i }})" aria-label="{{ $img['type'] === 'video' ? __('site.gallery.open_video') : __('site.gallery.open_photo') }}: {{ $img['alt'] }}">
                            @if ($img['type'] === 'video')
                                <video class="block h-auto w-full transition duration-700 ease-(--ease-soft) group-hover:scale-[1.03]" muted loop playsinline preload="none" disablepictureinpicture
                                       poster="{{ $img['poster'] }}" @if ($img['width']) width="{{ $img['width'] }}" height="{{ $img['height'] }}" @endif
                                       @if ($img['autoplay']) data-autoplay data-src="{{ $img['src_mobile'] ?? $img['src'] }}" @endif aria-hidden="true"></video>
                                @if ($img['autoplay'])
                                    <span class="pointer-events-none absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-forest/60 px-2.5 py-1 text-[0.7rem] font-bold uppercase tracking-[0.14em] text-cream backdrop-blur-sm"><x-icon name="play" class="size-3" />{{ __('site.gallery.video_badge') }}</span>
                                @else
                                    <span class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-3 bg-forest/30 text-cream transition group-hover:bg-forest/40">
                                        <span class="grid size-16 place-items-center rounded-full bg-cream/95 text-emerald shadow-xl transition group-hover:scale-110"><x-icon name="play" class="size-6" /></span>
                                        <span class="rounded-full bg-forest/60 px-3 py-1 text-sm font-semibold backdrop-blur-sm">{{ $img['alt'] }}</span>
                                    </span>
                                @endif
                            @else
                                <img src="{{ $img['src'] }}" @if ($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="(min-width:1024px) 33vw, 50vw" @endif
                                     alt="{{ $img['alt'] }}" @if ($img['width']) width="{{ $img['width'] }}" height="{{ $img['height'] }}" @endif
                                     class="h-auto w-full transition duration-700 ease-(--ease-soft) group-hover:scale-[1.03]" loading="lazy" decoding="async">
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>

            @if ($items->count() > $limit)
                <div class="mt-10 text-center">
                    <button type="button" class="btn-primary" x-show="!expanded" @click="expanded = true">{{ __('site.gallery.view_all') }} ({{ $items->count() }})</button>
                    <button type="button" class="btn-ghost text-emerald" x-cloak x-show="expanded" @click="expanded = false; $el.closest('section').scrollIntoView()">{{ __('site.gallery.show_less') }}</button>
                </div>
            @endif

            {{-- Lightbox: модальное окно, клавиатура, свайп --}}
            <div x-cloak x-show="lightbox !== null" x-trap.inert.noscroll="lightbox !== null" x-transition.opacity
                 @keydown.escape.window="close()" @keydown.arrow-right.window="lightbox !== null && next()" @keydown.arrow-left.window="lightbox !== null && prev()"
                 class="on-dark fixed inset-0 z-[70] flex flex-col bg-forest/97 text-cream" role="dialog" aria-modal="true" aria-label="{{ __('site.gallery.lightbox.label') }}">
                <div class="flex items-center justify-between p-4 sm:p-6">
                    <p class="text-sm text-cream/70" aria-live="polite" x-text="counter()"></p>
                    <button type="button" class="grid size-12 place-items-center rounded-full border border-cream/25 hover:bg-cream/10" @click="close()" aria-label="{{ __('site.gallery.lightbox.close') }}"><x-icon name="close" /></button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-20" @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)">
                    <template x-if="current()">
                        <figure class="flex h-full max-h-full flex-col items-center justify-center">
                            <template x-if="current().type === 'video'">
                                <video :src="(matchMedia('(max-width: 767px)').matches && current().src_mobile) || current().src" :poster="current().poster"
                                       controls autoplay playsinline :muted="current().autoplay" :loop="current().autoplay" class="max-h-[78vh] w-auto max-w-full rounded-xl bg-black"></video>
                            </template>
                            <template x-if="current().type !== 'video'">
                                <img :src="current().src" :srcset="current().srcset" sizes="100vw" :alt="current().alt" class="max-h-[78vh] w-auto max-w-full rounded-xl object-contain">
                            </template>
                            <figcaption class="mt-4 px-4 text-center text-sm text-cream/75" x-text="current().alt"></figcaption>
                        </figure>
                    </template>
                    <button type="button" class="absolute left-2 top-1/2 hidden size-12 -translate-y-1/2 place-items-center rounded-full border border-cream/25 hover:bg-cream/10 sm:left-6 sm:grid" @click="prev()" aria-label="{{ __('site.gallery.lightbox.prev') }}"><x-icon name="chevron-left" /></button>
                    <button type="button" class="absolute right-2 top-1/2 hidden size-12 -translate-y-1/2 place-items-center rounded-full border border-cream/25 hover:bg-cream/10 sm:right-6 sm:grid" @click="next()" aria-label="{{ __('site.gallery.lightbox.next') }}"><x-icon name="chevron-right" /></button>
                </div>
                <div class="flex justify-center gap-3 p-4 sm:hidden">
                    <button type="button" class="grid size-12 place-items-center rounded-full border border-cream/25" @click="prev()" aria-label="{{ __('site.gallery.lightbox.prev') }}"><x-icon name="chevron-left" /></button>
                    <button type="button" class="grid size-12 place-items-center rounded-full border border-cream/25" @click="next()" aria-label="{{ __('site.gallery.lightbox.next') }}"><x-icon name="chevron-right" /></button>
                </div>
            </div>
        @endif
    </div>
</section>
