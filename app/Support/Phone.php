<?php

namespace App\Support;

/**
 * Numéros de téléphone sénégalais, pour se connecter avec son numéro.
 * Accepte « 77 123 45 67 », « 771234567 », « +221 77 123 45 67 » ou « 00221… » ;
 * garde 9 chiffres : mobile (70, 71, 72, 75, 76, 77, 78) ou fixe (33).
 */
class Phone
{
    public static function normalize(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if (str_starts_with($digits, '00221')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '221') && strlen($digits) === 12) {
            $digits = substr($digits, 3);
        }

        return preg_match('/^(7[0125678]|33)\d{7}$/', $digits) ? $digits : null;
    }

    /** « 771234567 » → « 77 123 45 67 ». */
    public static function format(string $digits): string
    {
        return preg_replace('/^(\d{2})(\d{3})(\d{2})(\d{2})$/', '$1 $2 $3 $4', $digits);
    }

    /** Ce qui ressemble à un numéro (pas d'arobase, surtout des chiffres). */
    public static function looksLikePhone(string $value): bool
    {
        return ! str_contains($value, '@') && preg_match('/^[\d\s+().\-]+$/', trim($value)) === 1;
    }
}
