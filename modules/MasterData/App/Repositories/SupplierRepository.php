<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Repositories;

use App\Support\BaseRepository;
use App\Support\Concerns\HasSequentialCode;
use Illuminate\Database\Eloquent\Builder;
use Modules\MasterData\App\Models\Supplier;

class SupplierRepository extends BaseRepository
{
    use HasSequentialCode;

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

    /** Kode berikutnya, mis. SUP-001. */
    public function nextCode(): string
    {
        return $this->nextSequentialCode(self::CODE_PREFIX);
    }
}
