@php
    use App\Services\TelegramChannelService;
    use App\Support\Site;
    use Illuminate\Support\Carbon;
    $locale = app()->getLocale() === 'uz' ? 'uz_Latn' : app()->getLocale();
    $tgPosts = collect($telegramFeed['posts'] ?? [])->map(fn ($p) => TelegramChannelService::present($p));
    $tgChannel = $telegramFeed['channel'] ?? null;
    $channelUrl = Site::telegramChannelUrl();
    $igUrl = Site::instagramUrl();
    $igHandle = $igUrl ? '@'.trim((string) parse_url($igUrl, PHP_URL_PATH), '/') : null;
    $postDate = function (?string $iso) use ($locale) {
        if (! $iso) {
            return null;
        }
        $d = Carbon::parse($iso)->timezone(config('app.timezone'))->locale($locale);

        return $locale === 'uz_Latn' ? mb_strtolower($d->translatedFormat('j-F')) : $d->translatedFormat('j F');
    };
@endphp
<section id="social" class="py-24 sm:py-32" aria-labelledby="social-title">
    <div class="container-x">
        <div class="reveal max-w-2xl">
            <p class="eyebrow">{{ __('site.social.eyebrow') }}</p>
            <h2 id="social-title" class="h2 mt-5 text-emerald">{{ __('site.social.h2') }}</h2>
        </div>

        <div class="mt-12 grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2.1fr)]">
            {{-- Telegram: канал (если задан) или контакт для связи --}}
            <div class="reveal on-dark festive-bg flex flex-col justify-between gap-10 rounded-[2rem] p-8 text-cream sm:p-10">
                <div>
                    <span class="grid size-14 place-items-center rounded-full bg-[#2aabee] text-white"><x-icon name="telegram" class="size-7" /></span>
                    @if ($channelUrl)
                        <p class="mt-6 font-display text-[1.9rem] leading-tight">{{ $tgChannel['title'] ?? '@'.Site::telegramChannel() }}</p>
                        @if (! empty($tgChannel['subscribers']))
                            <p class="mt-2 text-sm font-semibold uppercase tracking-[0.16em] text-gold-light">{{ __('site.social.subscribers', ['count' => $tgChannel['subscribers']]) }}</p>
                        @endif
                        <p class="mt-5 text-lg leading-relaxed text-cream/85">{{ __('site.social.channel_text') }}</p>
                    @else
                        <p class="mt-6 font-display text-[1.9rem] leading-tight">{{ Site::telegramHandle() }}</p>
                        <p class="mt-5 text-lg leading-relaxed text-cream/85">{{ __('site.social.telegram_write_text') }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-3">
                    @if ($channelUrl)
                        <a href="{{ $channelUrl }}" target="_blank" rel="noopener" data-track="telegram_click" class="btn-gold">{{ __('site.social.telegram_cta') }} <x-icon name="external" class="size-4" /></a>
                        <a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="btn-ghost text-cream">{{ __('site.social.write_us') }}</a>
                    @else
                        <a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="btn-gold">{{ __('site.social.telegram_write_cta') }} <x-icon name="external" class="size-4" /></a>
                    @endif
                </div>
            </div>

            @if ($tgPosts->isNotEmpty())
                {{-- Последние посты канала: обновляются по расписанию (telegram:channel-refresh) --}}
                <ul class="reveal grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="{{ __('site.social.posts_label') }}">
                    @foreach ($tgPosts as $post)
                        <li @class(['max-xl:hidden' => $loop->index >= 4, 'max-sm:hidden' => $loop->index >= 3])>
                            <a href="{{ $post['url'] }}" target="_blank" rel="noopener" data-track="telegram_click"
                               class="group flex h-full flex-col overflow-hidden rounded-[1.5rem] bg-white ring-1 ring-emerald/8 transition duration-500 hover:-translate-y-1 hover:shadow-[0_24px_50px_-30px_rgb(11_42_34/0.45)]">
                                @if ($post['image'])
                                    <span class="relative block aspect-[4/3] overflow-hidden bg-beige">
                                        <img src="{{ $post['image'] }}" alt="" class="size-full object-cover transition duration-700 group-hover:scale-105" loading="lazy" decoding="async">
                                        @if ($post['video'])
                                            <span class="absolute left-3 top-3 grid size-9 place-items-center rounded-full bg-forest/70 text-cream backdrop-blur-sm"><x-icon name="play" class="size-4" /></span>
                                        @endif
                                    </span>
                                @endif
                                <span class="flex flex-1 flex-col p-5">
                                    @if ($post['text'])
                                        <span @class(['whitespace-pre-line break-words text-[0.95rem] leading-relaxed text-ink/80', 'line-clamp-3' => $post['image'], 'line-clamp-[9]' => ! $post['image']])>{{ $post['text'] }}</span>
                                    @endif
                                    <span class="mt-auto flex items-center justify-between gap-3 pt-4 text-xs font-semibold text-ink/50">
                                        <span>{{ $postDate($post['date']) }}</span>
                                        @if ($post['views'])
                                            <span class="inline-flex items-center gap-1"><x-icon name="eye" class="size-4" />{{ $post['views'] }}</span>
                                        @endif
                                    </span>
                                    <span class="sr-only">{{ __('site.social.read_post') }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @elseif ($igUrl)
                @include('site.partials.instagram-card', ['igUrl' => $igUrl, 'igHandle' => $igHandle])
            @endif
        </div>

        {{-- Instagram: лента через официальный API, иначе карточка профиля --}}
        @if ($instagramPosts->isNotEmpty())
            <div class="reveal mt-5">
                <ul class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                    @foreach ($instagramPosts as $p)
                        <li>
                            <a href="{{ $p['permalink'] }}" target="_blank" rel="noopener" data-track="instagram_click" class="group relative block aspect-square overflow-hidden rounded-2xl bg-beige">
                                @if ($p['image'])<img src="{{ $p['image'] }}" alt="{{ $p['caption'] ?? 'Instagram Izumrud' }}" class="size-full object-cover transition duration-700 group-hover:scale-105" loading="lazy" decoding="async">@endif
                                @if ($p['type'] !== 'IMAGE')
                                    <span class="absolute right-2.5 top-2.5 grid size-8 place-items-center rounded-full bg-forest/60 text-cream"><x-icon :name="$p['type'] === 'VIDEO' ? 'play' : 'layers'" class="size-4" /></span>
                                @endif
                                <span class="sr-only">{{ __('site.social.open_post') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($igUrl)
                    <a href="{{ $igUrl }}" target="_blank" rel="noopener" data-track="instagram_click" class="btn-primary mt-6"><x-icon name="instagram" class="size-4" />{{ __('site.social.instagram_cta') }}</a>
                @endif
            </div>
        @elseif ($igUrl && $tgPosts->isNotEmpty())
            <div class="mt-5">@include('site.partials.instagram-card', ['igUrl' => $igUrl, 'igHandle' => $igHandle, 'wide' => true])</div>
        @endif
    </div>
</section>
