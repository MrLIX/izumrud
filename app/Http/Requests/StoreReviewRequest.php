<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Carbon\CarbonImmutable;
use Closure;

class StoreReviewRequest extends LocalizedFormRequest
{
    protected function normalize(): void
    {
        $this->merge([
            'name' => $this->cleanText($this->input('name'), 80),
            'review_text' => $this->cleanText($this->input('review_text'), (int) config('izumrud.reviews.max_length')),
            'phone_e164' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        $min = (int) config('izumrud.reviews.min_length');
        $max = (int) config('izumrud.reviews.max_length');
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:32', function (string $attr, $value, Closure $fail) {
                if (! $this->input('phone_e164')) {
                    $fail(__('form.phone_invalid'));
                }
            }],
            'visit_date' => ['required', 'date_format:Y-m-d', function (string $attr, $value, Closure $fail) use ($today) {
                $d = CarbonImmutable::createFromFormat('!Y-m-d', $value, config('app.timezone'));
                if (! $d) {
                    return;
                }
                if ($d->gt($today)) {
                    $fail(__('form.visit_date_future'));
                } elseif ($d->lt($today->subYears(5))) {
                    $fail(__('form.visit_date_old'));
                }
            }],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_text' => ['required', 'string', "min:{$min}", "max:{$max}"],
            'consent' => ['accepted'],
            'show_masked_phone' => ['nullable', 'boolean'],
            'idempotency_key' => ['nullable', 'uuid'],
            'locale' => ['required'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        $len = __('form.text_length', ['min' => config('izumrud.reviews.min_length'), 'max' => config('izumrud.reviews.max_length')]);

        return [
            'name.required' => __('form.name_required'),
            'name.min' => __('form.name_invalid'),
            'name.max' => __('form.name_invalid'),
            'phone.required' => __('form.phone_required'),
            'phone.max' => __('form.phone_invalid'),
            'visit_date.required' => __('form.date_invalid'),
            'visit_date.date_format' => __('form.date_invalid'),
            'rating.*' => __('form.rating_required'),
            'review_text.required' => __('form.text_required'),
            'review_text.min' => $len,
            'review_text.max' => $len,
            'consent.accepted' => __('form.consent_required'),
            'idempotency_key.*' => __('site.errors.generic'),
            'website.prohibited' => __('form.spam'),
        ];
    }

    public function reviewData(): array
    {
        return [
            'name' => $this->input('name'),
            'phone' => $this->input('phone_e164'),
            'visit_date' => $this->input('visit_date'),
            'rating' => (int) $this->input('rating'),
            'review_text' => $this->input('review_text'),
            'show_masked_phone' => $this->boolean('show_masked_phone'),
            'locale' => $this->input('locale'),
            'idempotency_key' => $this->input('idempotency_key'),
        ];
    }
}
