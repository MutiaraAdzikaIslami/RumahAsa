<?php

namespace App\Support;

class NominalFormatter
{
    /**
     * Normalisasi input nominal format Indonesia (mis. "20.000.000", "20.000.000,50", "Rp 1.500.000,25")
     * maupun format numerik standar ("20000000", "20000000.50") menjadi string numerik bersih untuk validasi & DB.
     */
    public static function parse(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        // Hapus prefix Rp dan spasi
        $cleaned = preg_replace('/^rp\.?\s*/i', '', $raw);
        $cleaned = str_replace(' ', '', (string) $cleaned);

        if ($cleaned === '') {
            return null;
        }

        // Jika menggunakan koma sebagai pemisah desimal (format Indonesia: 20.000.000,50)
        if (str_contains($cleaned, ',')) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
            return $cleaned;
        }

        // Jika menggunakan titik sebagai pemisah ribuan tanpa desimal (mis. 20.000.000 atau 1.500)
        if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $cleaned)) {
            return str_replace('.', '', $cleaned);
        }

        return $cleaned;
    }

    /**
     * Format angka ke format Indonesia (pemisah ribuan titik, desimal koma bila ada pecahan).
     * Contoh: 20000000 -> "20.000.000", 20000000.50 -> "20.000.000,50".
     */
    public static function format(float|int|string|null $value, bool $withPrefix = false, string $prefix = 'Rp '): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $parsed = self::parse($value);
        if (!is_numeric($parsed)) {
            return (string) $value;
        }

        $num = round((float) $parsed, 2);
        $hasDecimals = abs($num - floor($num)) > 0.00001;
        $formatted = number_format($num, $hasDecimals ? 2 : 0, ',', '.');

        return $withPrefix ? $prefix . $formatted : $formatted;
    }

    /**
     * Format nilai awal untuk field input teks nominal (kosong jika null/empty).
     */
    public static function formatInput(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $parsed = self::parse($value);
        if (!is_numeric($parsed)) {
            return (string) $value;
        }

        $num = round((float) $parsed, 2);
        $hasDecimals = abs($num - floor($num)) > 0.00001;

        return number_format($num, $hasDecimals ? 2 : 0, ',', '.');
    }
}
