<?php

declare(strict_types=1);

namespace App\Support\Concerns;

use App\Support\SequentialCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Sisi kueri dari penomoran kode: mencari kode terbesar dengan prefix tertentu.
 * Aturan pembentukan nomornya sendiri ada di {@see SequentialCode}.
 *
 * Dipakai repository yang modelnya punya kolom `code` unik dan SoftDeletes.
 */
trait HasSequentialCode
{
    /**
     * Kode berikutnya untuk sebuah prefix.
     */
    public function nextSequentialCode(string $prefix, int $pad = SequentialCode::DEFAULT_PAD): string
    {
        return SequentialCode::next($prefix, $this->maxSequentialCode($prefix), $pad);
    }

    /**
     * Kode terbesar yang berpola `{prefix}{angka}`.
     *
     * Dua hal yang sering salah dan sengaja ditangani di sini:
     *
     * 1. **Pengurutan harus numerik.** `ORDER BY code` membandingkan string,
     *    sehingga `CUST-999` dianggap lebih besar daripada `CUST-1000` dan
     *    nomor urut berhenti bertambah begitu menembus 999.
     * 2. **Baris soft-delete ikut dihitung.** Constraint unique pada kolom
     *    `code` tidak peduli status hapus, jadi mengabaikannya akan
     *    menghasilkan kode yang ditolak database.
     *
     * Kode dengan akhiran non-angka (mis. diketik manual) disaring lebih dulu
     * supaya CAST tidak meledak.
     */
    public function maxSequentialCode(string $prefix): ?string
    {
        /** @var Builder<Model> $query */
        $query = $this->query();

        return $query
            // Setara `withTrashed()`, tapi tersedia pada Builder model apa pun:
            // trait ini tidak mengikat diri ke model yang pasti pakai SoftDeletes,
            // dan pada model tanpa soft delete pemanggilan ini tidak berefek.
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->whereRaw('code ~ ?', ['^'.preg_quote($prefix).'[0-9]+$'])
            // Offset wajib di-cast ke int: parameter terikat dikirim sebagai
            // teks, dan `substring(text FROM text)` adalah varian regex — bukan
            // varian posisi — sehingga hasilnya bukan nomor urut sama sekali.
            ->orderByRaw('CAST(SUBSTRING(code FROM ?::int) AS BIGINT) DESC', [strlen($prefix) + 1])
            ->value('code');
    }
}
