<?php

namespace App\Support;

/**
 * Нормализация телефонов в E.164 и маскирование для публичного вывода.
 * Узбекские номера: +998 и 9 цифр. Другие страны: + и 8–15 цифр.
 */
final class Phone
{
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $raw = trim($input);
        if ($raw === '' || preg_match('/[^\d\s()+\-.]/', $raw)) {
            return null;
        }

        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $hasPlus = true;
        }

        // Локальный узбекский формат: 90 143 47 74 или 8 90 143 47 74 / 0 90...
        if (! $hasPlus && strlen($digits) === 9) {
            $digits = '998'.$digits;
        } elseif (! $hasPlus && strlen($digits) === 10 && ($digits[0] === '8' || $digits[0] === '0')) {
            $digits = '998'.substr($digits, 1);
        } elseif (! $hasPlus && ! str_starts_with($digits, '998')) {
            return null;
        }

        if (str_starts_with($digits, '998')) {
            // Узбекистан: код оператора (2 цифры) + 7 цифр.
            return preg_match('/^998[1-9]\d{8}$/', $digits) ? '+'.$digits : null;
        }

        return preg_match('/^[1-9]\d{7,14}$/', $digits) ? '+'.$digits : null;
    }

    /** +998901434774 → +998 90 143 47 74 */
    public static function format(?string $e164): string
    {
        if (! $e164) {
            return '';
        }

        if (preg_match('/^\+998(\d{2})(\d{3})(\d{2})(\d{2})$/', $e164, $m)) {
            return "+998 {$m[1]} {$m[2]} {$m[3]} {$m[4]}";
        }

        return $e164;
    }

    /** +998901434774 → +998 90 *** ** 74 */
    public static function mask(?string $e164): ?string
    {
        if (! $e164) {
            return null;
        }

        if (preg_match('/^\+998(\d{2})\d{5}(\d{2})$/', $e164, $m)) {
            return "+998 {$m[1]} *** ** {$m[2]}";
        }

        $len = strlen($e164);
        if ($len < 7) {
            return null;
        }

        return substr($e164, 0, 4).' '.str_repeat('*', $len - 6).' '.substr($e164, -2);
    }
}
