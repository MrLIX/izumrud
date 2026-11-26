@php
    $locale = app()->getLocale();
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale($locale)->translatedFormat('F Y') : null;
    $minLen = config('izumrud.reviews.min_length');
    $maxLen = config('izumrud.reviews.max_length');
@endphp
<section id="reviews" class="py-24 sm:py-32" aria-labelledby="reviews-title"
         x-data="reviews({ page: {{ $reviews->currentPage() }}, lastPage: {{ $reviews->lastPage() }}, locale: '{{ $locale }}' })">
    <div class="container-x">
        <div class="reveal flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="eyebrow">{{ __('site.reviews.eyebrow') }}</p>
                <h2 id="reviews-title" class="h2 mt-5 text-emerald">{{ __('site.reviews.h2') }}</h2>
            </div>
            <button type="button" class="btn-primary" @click="formOpen = true; $nextTick(() => $refs.reviewName.focus())" :aria-expanded="formOpen.toString()" aria-controls="review-form">{{ __('site.reviews.write') }}</button>
        </div>

        @if ($reviews->isEmpty())
            <div class="reveal card-soft mt-12 flex max-w-2xl items-start gap-5 p-8">
                <x-icon name="heart" class="size-8 shrink-0 text-sage" />
                <p class="lead">{{ __('site.reviews.empty') }}</p>
            </div>
        @else
            <ul class="mt-12 columns-1 gap-5 md:columns-2 lg:columns-3" x-ref="list">
                @foreach ($reviews as $review)
                    @include('site.partials.review-card', ['r' => $review->toPublicArray(), 'fmt' => $fmt])
                @endforeach
                <template x-for="r in extra" :key="r.id">
                    <li class="mb-5 break-inside-avoid">
                        <article class="card-soft p-7">
                            <div class="flex gap-0.5 text-gold" :aria-label="r.ratingLabel"><template x-for="n in 5"><svg viewBox="0 0 24 24" class="size-4" :class="n <= r.rating ? '' : 'opacity-25'" fill="currentColor" aria-hidden="true"><path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9Z"/></svg></template></div>
                            <p class="mt-4 whitespace-pre-line leading-relaxed text-ink/85" x-text="r.text"></p>
                            <footer class="mt-6 border-t border-emerald/10 pt-4">
                                <p class="font-semibold text-emerald" x-text="r.name"></p>
                                <p class="mt-1 text-sm text-ink/55" x-text="r.meta"></p>
                            </footer>
                        </article>
                    </li>
                </template>
            </ul>
            <div class="mt-8 text-center" x-show="page < lastPage">
                <button type="button" class="btn-ghost text-emerald" @click="loadMore()" :disabled="loading">{{ __('site.reviews.load_more') }}</button>
            </div>
        @endif

        {{-- Форма отзыва --}}
        <div id="review-form" x-cloak x-show="formOpen" x-collapse class="mt-14">
            <div class="card-soft mx-auto max-w-3xl p-6 sm:p-10">
                <template x-if="!success">
                    <form @submit.prevent="submit($el)" novalidate>
                        <h3 class="text-3xl text-emerald">{{ __('site.reviews.form_title') }}</h3>
                        <p class="mt-2 text-sm text-ink/60">{{ __('site.reviews.form_note') }}</p>

                        <div class="mt-8 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="rv-name" class="field-label">{{ __('site.reviews.fields.name') }}</label>
                                <input id="rv-name" x-ref="reviewName" name="name" class="field" autocomplete="name" maxlength="80" required x-model="form.name" :aria-invalid="!!errors.name" aria-describedby="rv-name-err">
                                <p id="rv-name-err" class="field-error" x-show="errors.name" x-text="errors.name"></p>
                            </div>
                            <div>
                                <label for="rv-phone" class="field-label">{{ __('site.reviews.fields.phone') }}</label>
                                <input id="rv-phone" name="phone" type="tel" inputmode="tel" class="field" autocomplete="tel" placeholder="+998 90 123 45 67" required x-model="form.phone" @input="form.phone = formatPhone($event.target.value)" :aria-invalid="!!errors.phone" aria-describedby="rv-phone-err">
                                <p id="rv-phone-err" class="field-error" x-show="errors.phone" x-text="errors.phone"></p>
                            </div>
                            <div>
                                <label for="rv-date" class="field-label">{{ __('site.reviews.fields.visit_date') }}</label>
                                <input id="rv-date" name="visit_date" type="date" class="field" required x-model="form.visit_date" :max="today" :aria-invalid="!!errors.visit_date" aria-describedby="rv-date-err">
                                <p id="rv-date-err" class="field-error" x-show="errors.visit_date" x-text="errors.visit_date"></p>
                            </div>
                            <fieldset>
                                <legend class="field-label">{{ __('site.reviews.fields.rating') }}</legend>
                                <div class="flex gap-1" role="radiogroup">
                                    @foreach (__('site.reviews.stars') as $n => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="rating" value="{{ $n }}" class="peer sr-only" x-model.number="form.rating">
                                            <span class="grid size-11 place-items-center rounded-full text-gold/30 transition peer-focus-visible:ring-2 peer-focus-visible:ring-sage" :class="form.rating >= {{ $n }} && 'text-gold'" title="{{ $label }}">
                                                <x-icon name="star" class="size-7" /><span class="sr-only">{{ $n }} — {{ $label }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="field-error" x-show="errors.rating" x-text="errors.rating"></p>
                            </fieldset>
                        </div>
                        <div class="mt-5">
                            <label for="rv-text" class="field-label">{{ __('site.reviews.fields.text') }}</label>
                            <textarea id="rv-text" name="review_text" rows="5" class="field resize-y" minlength="{{ $minLen }}" maxlength="{{ $maxLen }}" required x-model="form.review_text" :aria-invalid="!!errors.review_text" aria-describedby="rv-text-hint rv-text-err"></textarea>
                            <p id="rv-text-hint" class="mt-2 text-xs text-ink/50"><span x-text="form.review_text.length"></span> / {{ $maxLen }} · {{ __('site.reviews.fields.text_hint', ['min' => $minLen, 'max' => $maxLen]) }}</p>
                            <p id="rv-text-err" class="field-error" x-show="errors.review_text" x-text="errors.review_text"></p>
                        </div>
                        <input type="text" name="website" x-model="form.website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                        <div class="mt-6 space-y-3">
                            <label class="flex items-start gap-3 text-sm text-ink/80"><input type="checkbox" class="check" x-model="form.consent" required> <span>{{ __('site.reviews.consent') }} (<a href="{{ route('site.privacy') }}" class="underline underline-offset-2" target="_blank">{{ __('site.footer.privacy') }}</a>)</span></label>
                            <p class="field-error" x-show="errors.consent" x-text="errors.consent"></p>
                            <label class="flex items-start gap-3 text-sm text-ink/80"><input type="checkbox" class="check" x-model="form.show_masked_phone"> <span>{{ __('site.reviews.consent_phone') }}</span></label>
                        </div>
                        <p class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" x-show="errorMessage" x-text="errorMessage" role="alert"></p>
                        <button type="submit" class="btn-primary mt-6 w-full sm:w-auto" :disabled="sending">
                            <span x-show="!sending">{{ __('site.reviews.submit') }}</span><span x-cloak x-show="sending">{{ __('site.reviews.sending') }}</span>
                        </button>
                    </form>
                </template>
                <div x-show="success" role="status" class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-emerald text-cream"><x-icon name="check" /></span>
                    <p class="text-lg text-emerald">{{ __('site.reviews.success') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
