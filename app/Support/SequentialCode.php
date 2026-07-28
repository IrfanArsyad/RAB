<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan penomoran kode dokumen: `{prefix}{urut berpadding}`, mis. `CUST-001`
 * atau `RAB-2026-001`.
 *
 * Sengaja dipisah sebagai fungsi murni supaya aturannya bisa diuji tanpa
 * database, dan supaya hanya ada satu tempat yang tahu bagaimana nomor urut
 * dibentuk — kueri "kode terbesar" ditangani terpisah oleh repository.
 */
final class SequentialCode
{
    /** Lebar padding bawaan; cukup untuk 999 dokumen sebelum melebar sendiri. */
    public const int DEFAULT_PAD = 3;

    /**
     * @param  string|null  $lastCode  kode terbesar yang sudah ada dengan prefix sama
     */
    public static function next(string $prefix, ?string $lastCode, int $pad = self::DEFAULT_PAD): string
    {
        $sequence = self::sequenceOf($prefix, $lastCode) + 1;

        // str_pad tidak memotong: begitu tembus 999, nomor melebar jadi 1000
        // dan tetap berurutan selama pengurutannya numerik, bukan leksikal.
        return $prefix.str_pad((string) $sequence, $pad, '0', STR_PAD_LEFT);
    }

    /**
     * Nomor urut yang terkandung pada sebuah kode. Mengembalikan 0 bila kode
     * kosong atau tidak berpola `{prefix}{angka}`.
     */
    public static function sequenceOf(string $prefix, ?string $lastCode): int
    {
        if ($lastCode === null || ! str_starts_with($lastCode, $prefix)) {
            return 0;
        }

        $suffix = substr($lastCode, strlen($prefix));

        return ctype_digit($suffix) ? (int) $suffix : 0;
    }
}
