<li class="mb-5 break-inside-avoid">
    <article class="card-soft p-7">
        <div class="flex gap-0.5 text-gold" role="img" aria-label="{{ __('site.reviews.rating_label', ['rating' => $r['rating']]) }}">
            @for ($n = 1; $n <= 5; $n++)
                <x-icon name="star" @class(['size-4', 'opacity-25' => $n > $r['rating']]) />
            @endfor
        </div>
        <p class="mt-4 whitespace-pre-line leading-relaxed text-ink/85">{{ $r['text'] }}</p>
        <footer class="mt-6 border-t border-emerald/10 pt-4">
            <p class="flex flex-wrap items-center gap-2 font-semibold text-emerald">
                {{ $r['name'] }}
                @if ($r['is_verified'])
                    <span class="inline-flex items-center gap-1 rounded-full bg-sage/12 px-2.5 py-0.5 text-xs font-semibold text-sage"><x-icon name="shield" class="size-3.5" />{{ __('site.reviews.verified') }}</span>
                @endif
            </p>
            <p class="mt-1 text-sm text-ink/55">
                @if ($r['visit_date']){{ __('site.reviews.visited', ['date' => $fmt($r['visit_date'])]) }}@endif
                @if ($r['masked_phone']) · {{ $r['masked_phone'] }}@endif
            </p>
        </footer>
    </article>
</li>
