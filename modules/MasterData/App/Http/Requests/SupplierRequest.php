<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\MasterData\App\Enums\SupplierType;

class SupplierRequest extends MasterDataRequest
{
    protected function moduleName(): string
    {
        return 'master-supplier';
    }

    protected function routeParameter(): string
    {
        return 'supplier';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => $this->codeRules('suppliers'),
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(SupplierType::values())],
            'npwp' => ['nullable', 'string', 'max:30'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'payment_term_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'bank_name' => 'nama bank',
            'bank_account' => 'nomor rekening',
            'bank_account_name' => 'nama pemilik rekening',
        ]);
    }
}
