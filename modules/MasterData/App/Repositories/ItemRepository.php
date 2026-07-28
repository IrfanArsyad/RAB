<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Repositories;

use App\Support\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Modules\MasterData\App\Models\Item;

class ItemRepository extends BaseRepository
{
    private const string CODE_PREFIX = 'MAT-';

    protected function model(): string
    {
        return Item::class;
    }

    /**
     * Kode berikutnya, mis. MAT-001, MAT-002. Dihitung dari kode terbesar yang
     * sudah ada (termasuk yang soft-delete) supaya tidak pernah bentrok dengan
     * constraint unique di kolom `code`.
     */
    public function nextCode(): string
    {
        /** @var Builder<Item> $query */
        $query = $this->query();

        $last = $query
            ->withTrashed()
            ->where('code', 'like', self::CODE_PREFIX.'%')
            ->orderByDesc('code')
            ->value('code');

        $sequence = $last === null ? 1 : ((int) substr($last, strlen(self::CODE_PREFIX))) + 1;

        return self::CODE_PREFIX.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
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
