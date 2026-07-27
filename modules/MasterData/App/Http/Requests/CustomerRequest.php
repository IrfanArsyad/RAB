<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\MasterData\App\Enums\PartyType;

class CustomerRequest extends MasterDataRequest
{
    protected function moduleName(): string
    {
        return 'master-customer';
    }

    protected function routeParameter(): string
    {
        return 'customer';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => $this->codeRules('customers'),
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(PartyType::values())],
            'npwp' => ['nullable', 'string', 'max:30'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'payment_term_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }
}
