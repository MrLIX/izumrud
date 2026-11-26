<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class LocalizedFormRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $locale = (string) $this->input('locale');
        $locale = in_array($locale, config('izumrud.locales'), true) ? $locale : config('izumrud.default_locale');
        app()->setLocale($locale);
        $this->merge(['locale' => $locale]);
        $this->normalize();
    }

    protected function normalize(): void {}

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => __('site.errors.fix_fields'),
            'errors' => $validator->errors(),
        ], 422));
    }

    protected function cleanText(?string $value, int $max): string
    {
        $value = (string) $value;
        // Убираем управляющие символы, нормализуем пробелы.
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

        return mb_substr(trim(preg_replace('/[ \t]+/u', ' ', $value) ?? ''), 0, $max + 50);
    }
}
