<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Repositories;

use App\Support\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Modules\MasterData\App\Models\Supplier;

class SupplierRepository extends BaseRepository
{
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
}
