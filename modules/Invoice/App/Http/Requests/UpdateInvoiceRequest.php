<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Http\Requests;

use Modules\Invoice\App\Models\Invoice;

class UpdateInvoiceRequest extends InvoiceRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('update', 'invoice') ?? false;
    }

    protected function codeUniqueRule(): string
    {
        /** @var Invoice|null $invoice */
        $invoice = $this->route('invoice');

        return 'unique:invoices,code,'.($invoice?->getKey() ?? 'NULL');
    }
}
