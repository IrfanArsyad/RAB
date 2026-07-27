<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Invoice\App\Models\Invoice;
use Modules\Invoice\App\Models\InvoiceItem;

/**
 * Aturan bersama Store/Update.
 *
 * Rincian dikirim datar: setiap baris punya `uid` unik dari frontend dan
 * `parent_uid` yang menunjuk baris lain di payload yang sama. Aturan wildcard
 * hanya bisa memvalidasi tiap baris secara terpisah, jadi keutuhan pohon
 * (induk ada, tidak melingkar, tipe induk cocok) diperiksa di `after()`.
 */
abstract class InvoiceRequest extends FormRequest
{
    /** Batas kedalaman pohon supaya rekursi render & simpan tetap wajar. */
    private const int MAX_DEPTH = 5;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', $this->codeUniqueRule()],
            'title' => ['required', 'string', 'max:150'],
            'client_name' => ['nullable', 'string', 'max:150'],
            'client_address' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:150'],
            'issue_date' => ['required', 'date'],

            'discount_type' => ['required', 'in:'.Invoice::DISCOUNT_AMOUNT.','.Invoice::DISCOUNT_PERCENT],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],

            'items' => ['present', 'array', 'max:1000'],
            'items.*.uid' => ['required', 'string', 'max:40', 'distinct'],
            'items.*.parent_uid' => ['nullable', 'string', 'max:40'],
            'items.*.type' => ['required', 'in:'.implode(',', InvoiceItem::TYPES)],
            'items.*.position' => ['required', 'integer', 'min:0'],
            'items.*.label' => ['required', 'string', 'max:255'],
            'items.*.volume' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode invoice',
            'title' => 'judul pekerjaan',
            'client_name' => 'nama klien',
            'client_address' => 'alamat klien',
            'location' => 'lokasi',
            'issue_date' => 'tanggal',
            'discount_type' => 'jenis diskon',
            'discount_value' => 'nilai diskon',
            'tax_percent' => 'persentase PPN',
            'items' => 'rincian',
            'items.*.label' => 'uraian pekerjaan',
            'items.*.volume' => 'volume',
            'items.*.unit' => 'satuan',
            'items.*.unit_price' => 'harga satuan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.label.required' => 'Uraian pekerjaan pada baris ke-:position tidak boleh kosong.',
            'items.*.uid.distinct' => 'Terdapat baris rincian dengan ID ganda.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateDiscount($validator),
            fn (Validator $validator) => $this->validateTree($validator),
        ];
    }

    /**
     * Store memakai `unique`, Update mengabaikan barisnya sendiri.
     */
    abstract protected function codeUniqueRule(): string;

    private function validateDiscount(Validator $validator): void
    {
        if ($this->input('discount_type') !== Invoice::DISCOUNT_PERCENT) {
            return;
        }

        if ((float) $this->input('discount_value', 0) > 100) {
            $validator->errors()->add('discount_value', 'Diskon persen tidak boleh lebih dari 100.');
        }
    }

    private function validateTree(Validator $validator): void
    {
        // Sengaja `mixed`: `after()` tetap jalan meski aturan wildcard gagal,
        // jadi baris yang bukan array pun masih bisa sampai ke sini.
        /** @var array<int, mixed> $items */
        $items = (array) $this->input('items', []);
        if ($items === []) {
            return;
        }

        /** @var array<string, array<string, mixed>> $byUid */
        $byUid = [];
        foreach ($items as $row) {
            if (is_array($row) && isset($row['uid']) && is_string($row['uid'])) {
                $byUid[$row['uid']] = $row;
            }
        }

        foreach ($items as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $parentUid = $row['parent_uid'] ?? null;
            $type = $row['type'] ?? null;

            if ($parentUid !== null && $parentUid !== '' && ! isset($byUid[$parentUid])) {
                $validator->errors()->add("items.{$index}.parent_uid", 'Baris induk tidak ditemukan pada rincian yang dikirim.');

                continue;
            }

            $parentType = $parentUid ? ($byUid[$parentUid]['type'] ?? null) : null;

            if ($type === InvoiceItem::TYPE_CATEGORY && $parentType !== null) {
                $validator->errors()->add("items.{$index}.type", 'Kategori harus berada di level teratas.');
            }

            if ($type === InvoiceItem::TYPE_GROUP && $parentType === InvoiceItem::TYPE_ITEM) {
                $validator->errors()->add("items.{$index}.type", 'Sub-kelompok tidak boleh berada di dalam baris pekerjaan.');
            }

            if ($parentType === InvoiceItem::TYPE_ITEM) {
                $validator->errors()->add("items.{$index}.parent_uid", 'Baris pekerjaan tidak boleh punya baris anak.');
            }

            $depth = $this->depthOf($byUid, $row);
            if ($depth === null) {
                $validator->errors()->add("items.{$index}.parent_uid", 'Struktur rincian melingkar (baris menjadi induk dari dirinya sendiri).');
            } elseif ($depth > self::MAX_DEPTH) {
                $validator->errors()->add("items.{$index}.parent_uid", 'Kedalaman rincian melebihi '.self::MAX_DEPTH.' level.');
            }
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $byUid
     * @param  array<string, mixed>  $row
     * @return int|null null bila terdeteksi siklus
     */
    private function depthOf(array $byUid, array $row): ?int
    {
        $depth = 1;
        $seen = [];
        $current = $row;

        while (($parentUid = $current['parent_uid'] ?? null) !== null && $parentUid !== '') {
            if (isset($seen[$parentUid]) || ! isset($byUid[$parentUid])) {
                return isset($seen[$parentUid]) ? null : $depth;
            }

            $seen[$parentUid] = true;
            $current = $byUid[$parentUid];
            $depth++;

            if ($depth > self::MAX_DEPTH) {
                return $depth;
            }
        }

        return $depth;
    }
}
