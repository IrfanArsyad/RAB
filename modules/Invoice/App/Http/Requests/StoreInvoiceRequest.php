<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Http\Requests;

class StoreInvoiceRequest extends InvoiceRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('create', 'invoice') ?? false;
    }

    protected function codeUniqueRule(): string
    {
        return 'unique:invoices,code';
    }
}
