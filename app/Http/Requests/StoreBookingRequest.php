<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Carbon\CarbonImmutable;
use Closure;

class StoreBookingRequest extends LocalizedFormRequest
{
    protected function normalize(): void
    {
        $this->merge([
            'name' => $this->cleanText($this->input('name'), 80),
            'phone_e164' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $maxAhead = (int) config('izumrud.booking.max_days_ahead');
        $maxNights = (int) config('izumrud.booking.max_nights');

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:32', function (string $attr, $value, Closure $fail) {
                if (! $this->input('phone_e164')) {
                    $fail(__('form.phone_invalid'));
                }
            }],
            'check_in' => ['required', 'date_format:Y-m-d', function (string $attr, $value, Closure $fail) use ($today, $maxAhead) {
                $d = CarbonImmutable::createFromFormat('!Y-m-d', $value, config('app.timezone'));
                if (! $d) {
                    return;
                }
                if ($d->lt($today)) {
                    $fail(__('form.check_in_past'));
                } elseif ($d->gt($today->addDays($maxAhead))) {
                    $fail(__('form.check_in_too_far', ['days' => $maxAhead]));
                }
            }],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in', function (string $attr, $value, Closure $fail) use ($maxNights) {
                $in = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('check_in'));
                $out = CarbonImmutable::createFromFormat('!Y-m-d', (string) $value);
                if ($in && $out && $in->diffInDays($out) > $maxNights) {
                    $fail(__('form.stay_too_long', ['nights' => $maxNights]));
                }
            }],
            'consent' => ['accepted'],
            'idempotency_key' => ['required', 'uuid'],
            'locale' => ['required'],
            'website' => ['prohibited'], // honeypot
            'source' => ['nullable', 'string', 'max:150'],
            'referrer' => ['nullable', 'string', 'max:500'],
            'utm_source' => ['nullable', 'string', 'max:150'],
            'utm_medium' => ['nullable', 'string', 'max:150'],
            'utm_campaign' => ['nullable', 'string', 'max:150'],
            'utm_content' => ['nullable', 'string', 'max:150'],
            'utm_term' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('form.name_required'),
            'name.min' => __('form.name_invalid'),
            'name.max' => __('form.name_invalid'),
            'phone.required' => __('form.phone_required'),
            'phone.max' => __('form.phone_invalid'),
            'check_in.required' => __('form.check_in_required'),
            'check_in.date_format' => __('form.date_invalid'),
            'check_out.required' => __('form.check_out_required'),
            'check_out.date_format' => __('form.date_invalid'),
            'check_out.after' => __('form.check_out_after'),
            'consent.accepted' => __('form.consent_required'),
            'idempotency_key.*' => __('site.errors.generic'),
            'website.prohibited' => __('form.spam'),
            '*.max' => __('site.errors.generic'),
        ];
    }

    /** Данные для сохранения. */
    public function bookingData(): array
    {
        $utm = collect(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'])
            ->mapWithKeys(fn ($k) => [$k => $this->filled($k) ? mb_substr(strip_tags((string) $this->input($k)), 0, 150) : null])
            ->all();

        return [
            'name' => $this->input('name'),
            'phone' => $this->input('phone_e164'),
            'check_in' => $this->input('check_in'),
            'check_out' => $this->input('check_out'),
            'locale' => $this->input('locale'),
            'idempotency_key' => $this->input('idempotency_key'),
            'source' => $this->resolveSource($utm),
            'referrer' => $this->filled('referrer') ? mb_substr((string) $this->input('referrer'), 0, 500) : null,
            ...$utm,
        ];
    }

    /** Источник: UTM, иначе домен реферера, иначе direct/unknown. Ничего не выдумываем. */
    private function resolveSource(array $utm): string
    {
        if ($utm['utm_source']) {
            return mb_substr(implode(' / ', array_filter([$utm['utm_source'], $utm['utm_medium']])), 0, 150);
        }

        $host = parse_url((string) $this->input('referrer'), PHP_URL_HOST);
        $own = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($host) && $host !== '' && $host !== $own && $host !== $this->getHost()) {
            return mb_substr('referral / '.preg_replace('/^www\./', '', $host), 0, 150);
        }

        return 'direct/unknown';
    }
}
