<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Repositories;

use App\Support\BaseRepository;
use Modules\MasterData\App\Models\ItemCategory;

class ItemCategoryRepository extends BaseRepository
{
    protected function model(): string
    {
        return ItemCategory::class;
    }
}
