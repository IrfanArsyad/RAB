<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Repositories;

use App\Support\BaseRepository;
use App\Support\Concerns\HasSequentialCode;
use Illuminate\Database\Eloquent\Builder;
use Modules\MasterData\App\Models\Item;

class ItemRepository extends BaseRepository
{
    use HasSequentialCode;

    private const string CODE_PREFIX = 'MAT-';

    protected function model(): string
    {
        return Item::class;
    }

    /** Kode berikutnya, mis. MAT-001. */
    public function nextCode(): string
    {
        return $this->nextSequentialCode(self::CODE_PREFIX);
    }

    /**
     * Listing item selalu menampilkan kategori dan satuan, jadi keduanya
     * di-eager-load supaya tidak memicu query per baris.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Item>
     */
    public function listQuery(array $filters = []): Builder
    {
        return $this->query()
            ->with(['category:id,name', 'unit:id,code,name'])
            ->when(
                ! empty($filters['type']),
                fn (Builder $q) => $q->where('type', $filters['type']),
            )
            ->when(
                ! empty($filters['item_category_id']),
                fn (Builder $q) => $q->where('item_category_id', (int) $filters['item_category_id']),
            );
    }
}
