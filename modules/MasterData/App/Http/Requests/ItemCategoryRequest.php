<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Requests;

class ItemCategoryRequest extends MasterDataRequest
{
    protected function moduleName(): string
    {
        return 'master-item-category';
    }

    protected function routeParameter(): string
    {
        return 'item_category';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => $this->codeRules('item_categories'),
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }
}
