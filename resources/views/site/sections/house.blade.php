@php
    use App\Support\Site;
    $stages = config('izumrud.house');
    $alt = fn (string $slug) => __("site.gallery.photos.$slug");
    // Ориентация клипа — по обложке, чтобы вертикальное видео занимало высокую ячейку.
    $vertical = function (string $slug) {
        $size = @getimagesize(public_path("media/videos/{$slug}-poster.webp"));

        return $size && $size[1] > $size[0];
    };
    $playstation = Site::playstationName();
@endphp
<section id="house" class="pt-24 sm:pt-32" aria-labelledby="house-title" x-data="stages">
    <div class="container-x">
        <div class="reveal grid gap-6 lg:grid-cols-2 lg:items-end">
            <div>
                <p class="eyebrow">{{ __('site.house.eyebrow') }}</p>
                <h2 id="house-title" class="h2 mt-5 text-emerald">{{ __('site.house.h2') }}</h2>
            </div>
            <p class="lead lg:pb-2">{{ __('site.house.text') }}</p>
        </div>
    </div>

    {{-- Навигация по зонам: липкая под шапкой, подсвечивает текущую зону --}}
    <nav class="sticky top-16 z-30 mt-12 border-y border-emerald/8 bg-cream/90 backdrop-blur-md" aria-label="{{ __('site.house.nav_label') }}">
        <ol x-ref="pills" class="container-x flex gap-2 overflow-x-auto py-3 scrollbar-none">
            @foreach ($stages as $key => $stage)
                <li class="shrink-0">
                    <a href="#stage-{{ $key }}" data-stage-link="{{ $key }}"
                       class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition"
                       :class="active === '{{ $key }}' ? 'bg-emerald text-cream' : 'text-emerald/75 hover:bg-emerald/8'">
                        <span class="font-display text-[0.95rem] opacity-70">{{ sprintf('%02d', $loop->iteration) }}</span>{{ __("site.house.stages.$key.label") }}
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    @foreach ($stages as $key => $stage)
        @php
            $t = __("site.house.stages.$key");
            $num = sprintf('%02d', $loop->iteration);
            $flip = $loop->even;
        @endphp
        <article id="stage-{{ $key }}" data-stage="{{ $key }}" aria-labelledby="stage-{{ $key }}-title"
                 @class(['stage scroll-mt-36 py-20 sm:py-24', 'bg-beige/60' => $loop->odd, 'bg-cream' => $loop->even])>
            <div class="container-x">
                @if ($key === 'bedrooms')
                    {{-- Спальни: карточки комнат с количеством мест --}}
                    <div class="reveal grid gap-8 lg:grid-cols-[1.1fr_1fr] lg:items-end">
                        <div>
                            <p class="stage-num">{{ $num }}<span>{{ $t['label'] }}</span></p>
                            <h3 id="stage-{{ $key }}-title" class="mt-4 text-[2rem] leading-tight text-emerald sm:text-[2.6rem]">{{ $t['title'] }}</h3>
                            <p class="lead mt-4">{{ $t['text'] }}</p>
                        </div>
                        <dl class="grid grid-cols-3 gap-px overflow-hidden rounded-2xl bg-emerald/10">
                            @foreach ($t['stats'] as $stat)
                                <div class="flex flex-col-reverse bg-cream px-4 py-5 text-center">
                                    <dt class="mt-1 text-xs font-semibold uppercase tracking-[0.14em] text-ink/60">{{ $stat['label'] }}</dt>
                                    <dd class="font-display text-[2.4rem] leading-none text-emerald">{{ $stat['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                    <ul class="mt-12 grid gap-5 md:grid-cols-3">
                        @foreach ($stage['rooms'] as $i => $room)
                            @php $rt = $t['rooms'][$i] ?? []; @endphp
                            <li class="reveal flex flex-col overflow-hidden rounded-[1.75rem] bg-white ring-1 ring-emerald/8">
                                @if ($room['video'])
                                    <x-clip :slug="$room['video']" :alt="$rt['title'] ?? ''" class="aspect-[4/3] rounded-none" />
                                @else
                                    <x-photo :slug="$room['photo']" :alt="$rt['title'] ?? ''" class="aspect-[4/3] rounded-none" sizes="(min-width: 768px) 33vw, 100vw" />
                                @endif
                                <div class="flex flex-1 flex-col p-6">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald px-3 py-1 text-sm font-bold text-cream"><x-icon name="bed" class="size-4" />{{ trans_choice('site.house.places', $room['places'], ['count' => $room['places']]) }}</span>
                                        @if ($room['ensuite'])
                                            <span class="rounded-full bg-gold/20 px-3 py-1 text-sm font-semibold text-gold-deep">{{ __('site.house.ensuite') }}</span>
                                        @endif
                                    </div>
                                    <h4 class="mt-4 font-display text-[1.45rem] leading-tight text-emerald">{{ $rt['title'] ?? '' }}</h4>
                                    <p class="mt-2 text-[0.95rem] leading-relaxed text-ink/70">{{ $rt['text'] ?? '' }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    @php
                        // Мозаика: первое фото крупно, затем клипы и остальные фото.
                        // Новогодние фото (ny-*) — только пока включена новогодняя тема.
                        $photos = array_values(array_filter($stage['photos'], fn ($p) => config('izumrud.season.new_year') || ! str_starts_with($p, 'ny-')));
                        $items = collect([['type' => 'photo', 'slug' => array_shift($photos)]])
                            ->concat(collect($stage['videos'] ?? [])->map(fn ($v) => ['type' => 'video', 'slug' => $v]))
                            ->concat(collect($photos)->map(fn ($p) => ['type' => 'photo', 'slug' => $p]))
                            ->filter(fn ($m) => $m['slug'])->values();
                        $row = $key === 'bathrooms';
                    @endphp
                    <div class="grid items-start gap-10 lg:grid-cols-12 lg:gap-14">
                        <div @class(['reveal lg:sticky lg:top-40 lg:col-span-5', 'lg:order-2' => $flip])>
                            <p class="stage-num">{{ $num }}<span>{{ $t['label'] }}</span></p>
                            <h3 id="stage-{{ $key }}-title" class="mt-4 text-[2rem] leading-tight text-emerald sm:text-[2.6rem]">{{ $t['title'] }}</h3>
                            <p class="lead mt-4">{{ str_replace(':playstation', $playstation, $t['text']) }}</p>
                            <ul class="mt-7 flex flex-wrap gap-2">
                                @foreach ($t['features'] as $feature)
                                    <li class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-[0.92rem] font-medium text-emerald ring-1 ring-emerald/10">
                                        <x-icon name="check" class="size-4 text-sage" />{{ str_replace(':playstation', $playstation, $feature) }}
                                    </li>
                                @endforeach
                            </ul>
                            @if ($key === 'hall' && ($games ?? collect())->isNotEmpty())
                                {{-- Настольные игры — коротким списком, сами игры редактируются в /admin/games --}}
                                <p class="mt-6 flex items-start gap-3 rounded-2xl bg-white/70 px-5 py-4 text-[0.95rem] leading-relaxed text-ink/75 ring-1 ring-emerald/8">
                                    <x-icon name="dice" class="mt-0.5 size-5 shrink-0 text-gold" />
                                    <span><span class="font-semibold text-emerald">{{ __('site.house.games_title') }}:</span>
                                        {{ $games->map(fn ($g) => $g->name(app()->getLocale()))->implode(' · ') }} {{ __('site.board_games.more') }}.</span>
                                </p>
                            @endif
                        </div>

                        <div @class(['reveal grid grid-flow-dense gap-3 lg:col-span-7', 'lg:order-1' => $flip,
                                     'grid-cols-3 auto-rows-[10rem] sm:auto-rows-[14rem] lg:auto-rows-[15rem]' => $row,
                                     'grid-cols-2 auto-rows-[8.5rem] sm:grid-cols-3 sm:auto-rows-[10.5rem] lg:auto-rows-[9.5rem] xl:auto-rows-[11rem]' => ! $row])>
                            @foreach ($items as $m)
                                @php
                                    $span = match (true) {
                                        $row => 'row-span-2',
                                        $loop->first, $items->count() === 2 => 'col-span-2 sm:col-span-3 row-span-2',
                                        $m['type'] === 'video' && $vertical($m['slug']) => 'row-span-2',
                                        $m['type'] === 'video' => 'col-span-2 row-span-2',
                                        default => '',
                                    };
                                @endphp
                                @if ($m['type'] === 'video')
                                    <x-clip :slug="$m['slug']" :alt="__('site.gallery.videos.'.$m['slug'])" class="h-full rounded-2xl {{ $span }}" />
                                @else
                                    <x-photo :slug="$m['slug']" :alt="$alt($m['slug'])" class="h-full rounded-2xl {{ $span }}" />
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </article>
    @endforeach

    {{-- Комфорт круглый год --}}
    <div class="bg-cream pb-24 pt-4 sm:pb-32">
        <div class="container-x">
            <div class="reveal on-dark festive-bg overflow-hidden rounded-[2rem] text-cream">
                <div class="grid lg:grid-cols-[1fr_1.4fr]">
                    <div class="p-8 sm:p-12">
                        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-gold-light">{{ __('site.house.comfort.label') }}</p>
                        <h3 class="mt-4 text-[2.2rem] leading-tight">{{ __('site.house.comfort.title') }}</h3>
                    </div>
                    <ul class="grid grid-cols-2 gap-px bg-cream/10 sm:grid-cols-3 lg:grid-cols-5">
                        @foreach (__('site.house.comfort.items') as $i => $label)
                            <li class="flex flex-col justify-between gap-6 bg-forest/80 p-6 sm:p-8">
                                <x-icon :name="['thermo', 'flame', 'wind', 'wifi', 'snow'][$i] ?? 'check'" class="size-7 text-gold-light" />
                                <span class="font-medium">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
