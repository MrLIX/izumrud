@php use App\Support\Site; @endphp
<section id="booking" class="py-24 sm:py-32" aria-labelledby="booking-title">
    <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.25fr] lg:gap-20">
        <div class="reveal">
            <p class="eyebrow">{{ __('site.booking.eyebrow') }}</p>
            <h2 id="booking-title" class="h2 mt-5 text-emerald">{{ __('site.booking.h2') }}</h2>
            <p class="lead mt-6">{{ __('site.booking.text') }}</p>

            @if (config('izumrud.season.new_year'))
                <p class="mt-8 flex items-start gap-3 rounded-2xl bg-forest p-5 text-[0.95rem] text-cream">
                    <x-icon name="snow" class="mt-0.5 size-5 shrink-0 text-gold-light" />
                    <span>{{ __('site.booking.ny_note') }} <span class="mt-1 flex items-center gap-1.5 text-sm text-cream/70"><span class="size-2 rounded-full bg-berry ring-2 ring-cream/80"></span>{{ __('site.booking.ny_calendar') }}</span></span>
                </p>
            @endif
            <p class="mt-4 flex items-start gap-3 rounded-2xl bg-beige/70 p-5 text-[0.95rem] text-emerald">
                <x-icon name="heart" class="mt-0.5 size-5 shrink-0 text-sage" />{{ __('site.booking.family_note') }}
            </p>

            <div class="mt-10">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-ink/50">{{ __('site.booking.direct') }}</p>
                <div class="mt-4 flex flex-col gap-3 sm:flex-row lg:flex-col xl:flex-row">
                    <a href="tel:{{ Site::phone() }}" data-track="phone_click" class="flex items-center gap-3 rounded-2xl border border-emerald/12 px-5 py-4 transition hover:border-emerald/40">
                        <x-icon name="phone" class="size-5 text-sage" /><span class="font-semibold text-emerald">{{ Site::phoneDisplay() }}</span>
                    </a>
                    <a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="flex items-center gap-3 rounded-2xl border border-emerald/12 px-5 py-4 transition hover:border-emerald/40">
                        <x-icon name="telegram" class="size-5 text-sage" /><span class="font-semibold text-emerald">{{ Site::telegramHandle() }}</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="reveal">
            <div class="rounded-[2rem] bg-white p-6 shadow-[0_30px_80px_-40px_rgb(16_39_31/0.35)] ring-1 ring-emerald/8 sm:p-10" x-data="bookingForm">
                {{-- Форма работает через fetch → POST /api/bookings; данные не теряются при ошибке --}}
                <form x-show="!result" @submit.prevent="submit()" @focusin.once="track('booking_form_start')" novalidate>
                    <div class="grid gap-5">
                        <div>
                            <label for="bk-name" class="field-label">{{ __('site.booking.fields.name') }}</label>
                            <input id="bk-name" name="name" class="field" autocomplete="name" maxlength="80" required x-model="form.name" :aria-invalid="!!errors.name" aria-describedby="bk-name-err">
                            <p id="bk-name-err" class="field-error" x-show="errors.name" x-text="errors.name"></p>
                        </div>
                        <div>
                            <label for="bk-phone" class="field-label">{{ __('site.booking.fields.phone') }}</label>
                            <input id="bk-phone" name="phone" type="tel" inputmode="tel" class="field" autocomplete="tel" placeholder="+998 90 123 45 67" required
                                   x-model="form.phone" @input="form.phone = formatPhone($event.target.value)" @focus="!form.phone && (form.phone = '+998 ')" :aria-invalid="!!errors.phone" aria-describedby="bk-phone-err">
                            <p id="bk-phone-err" class="field-error" x-show="errors.phone" x-text="errors.phone"></p>
                        </div>
                        <div>
                            <label for="bk-dates" class="field-label">{{ __('site.booking.fields.dates') }}</label>
                            {{-- Календарь диапазона (flatpickr, локализован, Asia/Tashkent) → check_in / check_out --}}
                            <div class="relative">
                                <input id="bk-dates" x-ref="dates" type="text" readonly class="field cursor-pointer pr-11" placeholder="{{ __('site.booking.dates_placeholder') }}"
                                       :aria-invalid="!!(errors.check_in || errors.check_out)" aria-describedby="bk-dates-err" required>
                                <x-icon name="calendar" class="pointer-events-none absolute right-4 top-1/2 size-5 -translate-y-1/2 text-sage" />
                            </div>
                            <input type="hidden" name="check_in" :value="form.check_in">
                            <input type="hidden" name="check_out" :value="form.check_out">
                            <div id="bk-dates-err">
                                <p class="field-error" x-show="errors.check_in" x-text="errors.check_in"></p>
                                <p class="field-error" x-show="errors.check_out && errors.check_out !== errors.check_in" x-text="errors.check_out"></p>
                            </div>
                        </div>
                        <p class="flex items-center gap-2 text-sm text-ink/65" aria-live="polite">
                            <x-icon name="calendar" class="size-4 text-sage" />
                            <span x-show="nights() > 0" x-text="nightsLabel()"></span>
                            <span x-show="nights() <= 0">{{ __('site.booking.request_note') }}</span>
                        </p>

                        <input type="text" name="website" x-model="form.website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                        <label class="flex items-start gap-3 text-sm leading-relaxed text-ink/80">
                            <input type="checkbox" class="check" name="consent" required x-model="form.consent" :aria-invalid="!!errors.consent">
                            <span>{{ __('site.booking.consent') }} <a href="{{ route('site.rules') }}" target="_blank" class="underline underline-offset-2">{{ __('site.footer.rules') }}</a>, <a href="{{ route('site.privacy') }}" target="_blank" class="underline underline-offset-2">{{ __('site.footer.privacy') }}</a>.</span>
                        </label>
                        <p class="field-error -mt-3" x-show="errors.consent" x-text="errors.consent"></p>

                        <p class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" x-show="errorMessage" x-text="errorMessage" role="alert"></p>

                        <button type="submit" class="btn-primary min-h-14 w-full text-base" :disabled="sending" :aria-busy="sending.toString()">
                            <span x-show="!sending">{{ __('site.booking.submit') }}</span>
                            <span x-cloak x-show="sending" class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-cream/30 border-t-cream"></span>{{ __('site.booking.sending') }}</span>
                        </button>
                    </div>
                </form>

                <div x-cloak x-show="result" role="status" tabindex="-1" x-ref="success" class="outline-none">
                    <span class="grid size-14 place-items-center rounded-full bg-emerald text-cream"><x-icon name="check" class="size-7" /></span>
                    <h3 class="mt-6 text-[2.2rem] leading-tight text-emerald">{{ __('site.booking.success_title') }}</h3>
                    <p class="mt-3 font-semibold text-sage" x-text="result && @js(__('site.booking.request_id', ['id' => '__ID__'])).replace('__ID__', result.id)"></p>
                    <p class="lead mt-4">{{ __('site.booking.success') }}</p>
                    <p class="mt-8 text-sm text-ink/60">{{ __('site.booking.contact_alt') }}</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a href="tel:{{ Site::phone() }}" data-track="phone_click" class="btn-primary"><x-icon name="phone" class="size-4" />{{ Site::phoneDisplay() }}</a>
                        <a href="{{ Site::telegramUrl() }}" target="_blank" rel="noopener" data-track="telegram_click" class="btn-ghost text-emerald"><x-icon name="telegram" class="size-4" />Telegram</a>
                    </div>
                    <button type="button" class="mt-8 text-sm font-semibold text-emerald underline underline-offset-4" @click="reset()">{{ __('site.booking.new_request') }}</button>
                </div>
            </div>
        </div>
    </div>
</section>
