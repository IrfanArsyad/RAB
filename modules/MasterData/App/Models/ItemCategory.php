<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Models;

use App\Support\Traits\HasActiveScope;
use App\Support\Traits\Searchable;
use App\Support\Traits\SerializesDates;
use App\Support\Traits\Sortable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 * @property int $order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ItemCategory extends Model
{
    use HasActiveScope;
    use Searchable;
    use SerializesDates;
    use SoftDeletes;
    use Sortable;

    protected $fillable = ['code', 'name', 'description', 'is_active', 'order'];

    /** @var array<int, string> */
    protected array $searchable = ['code', 'name'];

    /** @var array<int, string> */
    protected array $sortable = ['code', 'name', 'order', 'is_active', 'created_at'];

    protected string $defaultSort = 'order';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
