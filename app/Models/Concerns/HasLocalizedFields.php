<?php

namespace App\Models\Concerns;

/** Поля вида name_ru / name_uz / name_en с откатом на другие языки, если перевод пуст. */
trait HasLocalizedFields
{
    public function localized(string $field, string $locale): ?string
    {
        $order = array_unique(array_merge([$locale], $locale === 'en' ? ['ru', 'uz'] : ['uz', 'ru', 'en']));
        foreach ($order as $loc) {
            $value = $this->getAttribute("{$field}_{$loc}");
            if (filled($value)) {
                return $value;
            }
        }

        return null;
    }
}
