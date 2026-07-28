<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Repositories;

use App\Support\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Modules\Invoice\App\Models\Invoice;

class InvoiceRepository extends BaseRepository
{
    protected function model(): string
    {
        return Invoice::class;
    }

    /**
     * Query untuk listing: sudah membawa nama pembuat supaya tidak lazy-load
     * per baris saat di-serialize ke Inertia.
     *
     * @return Builder<Invoice>
     */
    public function listQuery(): Builder
    {
        return $this->query()->with('creator:id,name');
    }

    /**
     * Invoice beserta seluruh baris rinciannya, siap dibangun jadi pohon.
     */
    public function withItems(Invoice $invoice): Invoice
    {
        return $invoice->load(['items', 'creator:id,name']);
    }

    /**
     * Kode terbesar yang berawalan `$prefix`, dipakai untuk menentukan nomor
     * urut berikutnya. Ikut memeriksa baris yang sudah soft-delete karena
     * constraint unique di kolom `code` tidak peduli status hapus.
     */
    public function maxCodeWithPrefix(string $prefix): ?string
    {
        /**
         * BaseRepository::query() generik (bukan per-model), jadi Larastan
         * tidak tahu Invoice pakai SoftDeletes tanpa anotasi ini.
         *
         * @var Builder<Invoice> $query
         */
        $query = $this->query();

        return $query
            ->withTrashed()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');
    }
}
