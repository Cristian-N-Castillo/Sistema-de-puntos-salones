<?php

namespace App\Support;

/**
 * Validación del RUN chileno, equivalente a la función run_valido() de bdsalon.
 */
final class Run
{
    /** Normaliza a la forma que exige bdsalon: sin puntos, con guion y K mayúscula. */
    public static function normalize(string $value): string
    {
        $clean = strtoupper(preg_replace('/[^0-9kK]/', '', $value) ?? '');

        return strlen($clean) < 2 ? $clean : substr($clean, 0, -1).'-'.substr($clean, -1);
    }

    public static function isValid(string $run): bool
    {
        if (! preg_match('/^[1-9][0-9]{0,7}-[0-9K]$/', $run)) {
            return false;
        }

        [$body, $digit] = explode('-', $run);
        $sum = 0;
        foreach (str_split(strrev($body)) as $position => $number) {
            $sum += (int) $number * (2 + $position % 6);
        }

        $expected = (11 - $sum % 11) % 11;

        return $digit === ($expected === 10 ? 'K' : (string) $expected);
    }
}
