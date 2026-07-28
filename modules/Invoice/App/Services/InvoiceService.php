<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Invoice\App\Models\Invoice;
use Modules\Invoice\App\Models\InvoiceItem;
use Modules\Invoice\App\Repositories\InvoiceRepository;

/**
 * Semua aturan hitung RAB/invoice terpusat di sini.
 *
 * Baris rincian dikirim frontend sebagai daftar datar (flat) berisi `uid` dan
 * `parent_uid` — bukan array bersarang — supaya kedalaman pohon bebas tapi tetap
 * bisa divalidasi dengan wildcard Form Request.
 */
class InvoiceService
{
    /** Kunci penampung level akar pada peta anak-per-induk. */
    private const string ROOT_KEY = '';

    /** Prefix kode invoice: RAB-{tahun}-{urut 3 digit}, mis. RAB-2026-001. */
    private const string CODE_PREFIX = 'RAB-';

    public function __construct(private readonly InvoiceRepository $repository) {}

    /**
     * Kode berikutnya untuk tahun berjalan. Nomor urut reset tiap tahun dan
     * dihitung dari kode terbesar yang sudah ada (termasuk yang soft-delete)
     * supaya tidak pernah bentrok dengan constraint unique di DB.
     */
    public function nextCode(): string
    {
        $prefix = self::CODE_PREFIX.now()->year.'-';
        $last = $this->repository->maxCodeWithPrefix($prefix);
        $sequence = $last === null ? 1 : ((int) substr($last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $userId = null): Invoice
    {
        return DB::transaction(function () use ($data, $userId): Invoice {
            /** @var array<int, array<string, mixed>> $items */
            $items = $data['items'] ?? [];
            unset($data['items']);

            /** @var Invoice $invoice */
            $invoice = $this->repository->create($data + ['created_by' => $userId]);

            $this->replaceItems($invoice, $items);

            return $invoice->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data): Invoice {
            /** @var array<int, array<string, mixed>> $items */
            $items = $data['items'] ?? [];
            unset($data['items']);

            $invoice->fill($data)->save();
            $this->replaceItems($invoice, $items);

            return $invoice->refresh();
        });
    }

    /**
     * Bangun pohon rincian untuk dikonsumsi frontend.
     *
     * @return array<int, array<string, mixed>>
     */
    public function tree(Invoice $invoice): array
    {
        $items = $invoice->relationLoaded('items')
            ? $invoice->items
            : $invoice->items()->get();

        /** @var Collection<int, Collection<int, InvoiceItem>> $byParent */
        $byParent = $items->groupBy(fn (InvoiceItem $item): int => $item->parent_id ?? 0);

        return $this->buildNodes($byParent, 0);
    }

    /**
     * Hitung diskon, PPN, dan total akhir dari subtotal.
     *
     * @return array{discount_amount: float, tax_amount: float, total: float}
     */
    public function summarize(float $subtotal, string $discountType, float $discountValue, float $taxPercent): array
    {
        $discount = $discountType === Invoice::DISCOUNT_PERCENT
            ? round($subtotal * $discountValue / 100, 2)
            : round($discountValue, 2);

        // Diskon tidak boleh membuat dasar pengenaan pajak jadi negatif.
        $discount = max(0.0, min($discount, $subtotal));

        $base = round($subtotal - $discount, 2);
        $tax = round($base * $taxPercent / 100, 2);

        return [
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total' => round($base + $tax, 2),
        ];
    }

    /**
     * Tulis ulang seluruh baris rincian lalu segarkan kolom total invoice.
     *
     * Strategi hapus-lalu-sisip dipilih ketimbang diffing: baris invoice tidak
     * direferensikan tabel lain, sehingga menjaga ID lama tidak memberi nilai
     * tambah dan diffing pohon jauh lebih rawan salah.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function replaceItems(Invoice $invoice, array $items): void
    {
        // Lewat query langsung, bukan relasi: relasi items() membawa orderBy dan
        // Postgres tidak menerima ORDER BY pada statement DELETE.
        InvoiceItem::query()->where('invoice_id', $invoice->getKey())->delete();

        $byParent = $this->groupByParent($items);
        $amounts = $this->computeAmounts($byParent);

        $this->insertLevel($invoice, $byParent, $amounts, self::ROOT_KEY, null);

        $subtotal = $amounts[self::ROOT_KEY] ?? 0.0;
        $summary = $this->summarize(
            $subtotal,
            (string) $invoice->discount_type,
            (float) $invoice->discount_value,
            (float) $invoice->tax_percent,
        );

        $invoice->forceFill(['subtotal' => $subtotal] + $summary)->save();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function groupByParent(array $items): array
    {
        /** @var array<string, array<int, array<string, mixed>>> $byParent */
        $byParent = [];

        foreach ($items as $row) {
            $parent = $row['parent_uid'] ?? null;
            $byParent[$parent === null || $parent === '' ? self::ROOT_KEY : (string) $parent][] = $row;
        }

        foreach ($byParent as &$rows) {
            usort($rows, fn (array $a, array $b): int => ((int) ($a['position'] ?? 0)) <=> ((int) ($b['position'] ?? 0)));
        }

        return $byParent;
    }

    /**
     * Hitung nilai setiap simpul secara bottom-up sebelum apa pun disimpan,
     * supaya tiap baris cukup satu query INSERT.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $byParent
     * @return array<string, float> uid => nilai; kunci ROOT_KEY berisi subtotal
     */
    private function computeAmounts(array $byParent): array
    {
        /** @var array<string, float> $amounts */
        $amounts = [];

        $walk = function (string $parentKey) use (&$walk, $byParent, &$amounts): float {
            $sum = 0.0;

            foreach ($byParent[$parentKey] ?? [] as $row) {
                $uid = (string) $row['uid'];
                $amount = ($row['type'] ?? null) === InvoiceItem::TYPE_ITEM
                    ? round((float) ($row['volume'] ?? 0) * (float) ($row['unit_price'] ?? 0), 2)
                    : $walk($uid);

                $amounts[$uid] = $amount;
                $sum += $amount;
            }

            return round($sum, 2);
        };

        $amounts[self::ROOT_KEY] = $walk(self::ROOT_KEY);

        return $amounts;
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $byParent
     * @param  array<string, float>  $amounts
     */
    private function insertLevel(Invoice $invoice, array $byParent, array $amounts, string $parentKey, ?int $parentId): void
    {
        foreach ($byParent[$parentKey] ?? [] as $position => $row) {
            $uid = (string) $row['uid'];
            $isItem = ($row['type'] ?? null) === InvoiceItem::TYPE_ITEM;

            /** @var InvoiceItem $model */
            $model = $invoice->items()->create([
                'parent_id' => $parentId,
                'type' => $row['type'],
                'position' => $position,
                'label' => $row['label'],
                'volume' => $isItem ? $row['volume'] ?? null : null,
                'unit' => $isItem ? $row['unit'] ?? null : null,
                'unit_price' => $isItem ? $row['unit_price'] ?? null : null,
                'amount' => $amounts[$uid] ?? 0.0,
                'note' => $row['note'] ?? null,
            ]);

            if (! $isItem) {
                $this->insertLevel($invoice, $byParent, $amounts, $uid, $model->id);
            }
        }
    }

    /**
     * @param  Collection<int, Collection<int, InvoiceItem>>  $byParent
     * @return array<int, array<string, mixed>>
     */
    private function buildNodes(Collection $byParent, int $parentKey): array
    {
        /** @var Collection<int, InvoiceItem> $children */
        $children = $byParent->get($parentKey) ?? collect();

        return $children
            ->sortBy('position')
            ->map(fn (InvoiceItem $item): array => [
                'uid' => 'db-'.$item->id,
                'id' => $item->id,
                'type' => $item->type,
                'label' => $item->label,
                'volume' => $item->volume,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'amount' => $item->amount,
                'note' => $item->note,
                'children' => $this->buildNodes($byParent, $item->id),
            ])
            ->values()
            ->all();
    }
}
