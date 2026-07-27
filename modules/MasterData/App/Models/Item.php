<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Models;

use App\Support\Traits\HasActiveScope;
use App\Support\Traits\Searchable;
use App\Support\Traits\SerializesDates;
use App\Support\Traits\Sortable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\MasterData\App\Enums\ItemType;

/**
 * `base_price` sengaja bertipe string (cast `decimal:2`) — lihat ADR-002:
 * nilai rupiah tidak pernah melewati float.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property ItemType $type
 * @property int|null $item_category_id
 * @property int|null $unit_id
 * @property string $base_price
 * @property string|null $specification
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ItemCategory|null $category
 * @property Unit|null $unit
 */
class Item extends Model
{
    use HasActiveScope;
    use Searchable;
    use SerializesDates;
    use SoftDeletes;
    use Sortable;

    protected $fillable = [
        'code',
        'name',
        'type',
        'item_category_id',
        'unit_id',
        'base_price',
        'specification',
        'is_active',
    ];

    /** @var array<int, string> */
    protected array $searchable = ['code', 'name', 'specification'];

    /** @var array<int, string> */
    protected array $sortable = ['code', 'name', 'type', 'base_price', 'is_active', 'created_at'];

    protected string $defaultSort = 'name';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'base_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ItemCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
