<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Repositories;

use App\Support\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Modules\MasterData\App\Models\Supplier;

class SupplierRepository extends BaseRepository
{
    private const string CODE_PREFIX = 'SUP-';

    protected function model(): string
    {
        return Supplier::class;
    }

    /**
     * @return Builder<Supplier>
     */
    public function filteredByType(?string $type): Builder
    {
        return $this->query()->when(
            $type !== null && $type !== '',
            fn (Builder $q) => $q->where('type', $type),
        );
    }

    /**
     * Kode berikutnya, mis. SUP-001, SUP-002. Dihitung dari kode terbesar yang
     * sudah ada (termasuk yang soft-delete) supaya tidak pernah bentrok dengan
     * constraint unique di kolom `code`.
     */
    public function nextCode(): string
    {
        /** @var Builder<Supplier> $query */
        $query = $this->query();

        $last = $query
            ->withTrashed()
            ->where('code', 'like', self::CODE_PREFIX.'%')
            ->orderByDesc('code')
            ->value('code');

        $sequence = $last === null ? 1 : ((int) substr($last, strlen(self::CODE_PREFIX))) + 1;

        return self::CODE_PREFIX.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
