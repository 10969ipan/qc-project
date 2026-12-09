<?php

namespace App\Helpers;

class ChecksheetHelper
{
    /**
     * Format initials string into XX / YY / ZZ format
     */
    public static function formatInitials(?string $value): ?string
    {
        if (is_null($value) || trim($value) === '') {
            return null;
        }

        // Remove non-alphabet characters
        $clean = preg_replace('/[^a-zA-Z]/', '', $value);
        if (empty($clean)) {
            return null;
        }

        $uppercase = strtoupper($clean);
        $chunks = str_split($uppercase, 2);
        return implode(' / ', $chunks);
    }

    /**
     * Normalisasi No Lot agar hanya angka murni tanpa nol di depan (misal "32." atau "032" -> "32").
     */
    public static function normalizeLotNumber(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === null || $digits === '') {
            return '';
        }

        $stripped = ltrim($digits, '0');
        return $stripped !== '' ? $stripped : '0';
    }

    /**
     * Variasi string No Lot untuk SARGable whereIn lookup terhadap data historis ("032", "0032", "32.").
     *
     * @return array<int, string>
     */
    public static function lotNumberVariants(string $normalizedLot): array
    {
        if ($normalizedLot === '') {
            return [];
        }

        return array_values(array_unique([
            $normalizedLot,
            '0' . $normalizedLot,
            '00' . $normalizedLot,
            $normalizedLot . '.',
        ]));
    }
}
