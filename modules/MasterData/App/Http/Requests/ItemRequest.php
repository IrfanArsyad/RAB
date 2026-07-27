<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\MasterData\App\Enums\ItemType;

class ItemRequest extends MasterDataRequest
{
    protected function moduleName(): string
    {
        return 'master-item';
    }

    protected function routeParameter(): string
    {
        return 'item';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => $this->codeRules('items'),
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::in(ItemType::values())],
            'item_category_id' => ['nullable', 'integer', Rule::exists('item_categories', 'id')->whereNull('deleted_at')],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            // Divalidasi sebagai string bernilai angka: rupiah tidak pernah
            // dilewatkan sebagai float (ADR-002).
            'base_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'specification' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'item_category_id' => 'kategori',
            'unit_id' => 'satuan',
            'base_price' => 'harga acuan',
            'specification' => 'spesifikasi',
        ]);
    }
}
