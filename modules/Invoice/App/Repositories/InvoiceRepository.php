<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Repositories;

use App\Support\BaseRepository;
use App\Support\Concerns\HasSequentialCode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Invoice\App\Models\Invoice;

class InvoiceRepository extends BaseRepository
{
    use HasSequentialCode;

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
}
