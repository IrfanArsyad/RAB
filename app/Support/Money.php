<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aritmetika uang berbasis string (ADR-002).
 *
 * Nilai rupiah tidak pernah melewati `float`: penjumlahan ratusan baris
 * bernilai miliaran bisa menyimpang beberapa rupiah, dan selisih itu akan
 * muncul di buku besar. Semua operasi memakai BCMath dan mengembalikan string
 * berskala tetap, siap disimpan ke kolom `decimal(18,2)` maupun dikirim ke
 * frontend apa adanya.
 *
 * Frontend menerima string dan hanya memformatnya untuk tampilan — server
 * tetap satu-satunya yang berwenang atas angka.
 */
final class Money
{
    /** Jumlah desimal yang disimpan; sesuai `decimal(18,2)`. */
    public const int SCALE = 2;

    public static function of(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return self::zero();
        }

        // Terima juga format Indonesia ("1.257.523,50") supaya nilai dari
        // form tidak perlu dinormalkan di banyak tempat.
        $normalized = is_string($value)
            ? self::normalize($value)
            : (string) $value;

        if (! is_numeric($normalized)) {
            return self::zero();
        }

        return bcadd($normalized, '0', self::SCALE);
    }

    public static function zero(): string
    {
        return bcadd('0', '0', self::SCALE);
    }

    public static function add(string|int|float|null $a, string|int|float|null $b): string
    {
        return bcadd(self::of($a), self::of($b), self::SCALE);
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b): string
    {
        return bcsub(self::of($a), self::of($b), self::SCALE);
    }

    /**
     * Perkalian dipakai untuk volume × harga satuan. Volume boleh punya lebih
     * banyak desimal daripada uang, jadi dikalikan pada skala lebih tinggi
     * dulu baru dibulatkan sekali di akhir.
     */
    public static function multiply(string|int|float|null $amount, string|int|float|null $multiplier): string
    {
        $product = bcmul(self::of($amount), self::decimal($multiplier), self::SCALE + 4);

        return self::round($product);
    }

    /**
     * @param  string|int|float|null  $percent  mis. "11" untuk 11%
     */
    public static function percentOf(string|int|float|null $amount, string|int|float|null $percent): string
    {
        $raw = bcdiv(
            bcmul(self::of($amount), self::decimal($percent), self::SCALE + 4),
            '100',
            self::SCALE + 4,
        );

        return self::round($raw);
    }

    /**
     * @return int -1 bila $a < $b, 0 bila sama, 1 bila $a > $b
     */
    public static function compare(string|int|float|null $a, string|int|float|null $b): int
    {
        return bccomp(self::of($a), self::of($b), self::SCALE);
    }

    public static function max(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::compare($a, $b) >= 0 ? self::of($a) : self::of($b);
    }

    public static function min(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::compare($a, $b) <= 0 ? self::of($a) : self::of($b);
    }

    public static function isZero(string|int|float|null $value): bool
    {
        return self::compare($value, '0') === 0;
    }

    /**
     * Angka non-uang (volume, persentase) — skala lebih longgar supaya
     * ketelitian tidak hilang sebelum dikalikan.
     */
    private static function decimal(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        $normalized = is_string($value) ? self::normalize($value) : (string) $value;

        return is_numeric($normalized) ? $normalized : '0';
    }

    /** Pembulatan setengah ke atas pada SCALE, dilakukan sekali di akhir. */
    private static function round(string $value): string
    {
        $offset = bcdiv('1', bcpow('10', (string) (self::SCALE + 1)), self::SCALE + 4);
        $offset = bcmul($offset, '5', self::SCALE + 4);

        $adjusted = str_starts_with($value, '-')
            ? bcsub($value, $offset, self::SCALE + 4)
            : bcadd($value, $offset, self::SCALE + 4);

        return bcadd($adjusted, '0', self::SCALE);
    }

    /**
     * "1.257.523,50" → "1257523.50" ; "418.985.332" → "418985332" ;
     * "1257523.50" tetap.
     *
     * Titik ambigu: bisa pemisah ribuan (gaya Indonesia) atau desimal (gaya
     * mesin). Aturannya: ada koma → titik pasti ribuan; lebih dari satu titik →
     * juga pasti ribuan; selain itu titik diperlakukan sebagai desimal, karena
     * nilai yang datang dari server maupun JSON selalu berformat mesin.
     */
    private static function normalize(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '0';
        }

        if (str_contains($value, ',')) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }

        if (substr_count($value, '.') > 1) {
            return str_replace('.', '', $value);
        }

        return $value;
    }
}
