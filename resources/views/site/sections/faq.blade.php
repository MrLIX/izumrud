<section id="faq" class="bg-beige/60 py-24 sm:py-32" aria-labelledby="faq-title">
    <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.5fr] lg:gap-20">
        <div class="reveal lg:sticky lg:top-28 lg:self-start">
            <p class="eyebrow">{{ __('site.faq.eyebrow') }}</p>
            <h2 id="faq-title" class="h2 mt-5 text-emerald">{{ __('site.faq.h2') }}</h2>
        </div>
        {{-- Accordion: ответы есть в SSR HTML; без JS все открыты --}}
        <div class="reveal divide-y divide-emerald/12 border-y border-emerald/12" x-data="{ openIdx: 0 }">
            @foreach (__('site.faq.items') as $i => $item)
                <div>
                    <h3 class="font-sans text-base" style="font-family: var(--font-sans)">
                        <button type="button" id="faq-q-{{ $i }}" aria-controls="faq-a-{{ $i }}" @click="openIdx = openIdx === {{ $i }} ? null : {{ $i }}"
                                :aria-expanded="(openIdx === {{ $i }}).toString()" aria-expanded="true"
                                class="flex w-full items-center justify-between gap-6 py-6 text-left text-[1.08rem] font-semibold text-emerald">
                            {{ $item['q'] }}
                            <x-icon name="chevron-down" class="size-5 shrink-0 transition-transform duration-300" x-bind:class="openIdx === {{ $i }} && 'rotate-180'" />
                        </button>
                    </h3>
                    <div id="faq-a-{{ $i }}" role="region" aria-labelledby="faq-q-{{ $i }}" x-show="openIdx === {{ $i }}" x-collapse>
                        <p class="pb-6 pr-10 leading-relaxed text-ink/75">{{ $item['a'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
