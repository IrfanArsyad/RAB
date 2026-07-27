<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Models;

use App\Support\Traits\SerializesDates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceItem extends Model
{
    use SerializesDates;

    public const string TYPE_CATEGORY = 'category';

    public const string TYPE_GROUP = 'group';

    public const string TYPE_ITEM = 'item';

    /** @var array<int, string> */
    public const array TYPES = [self::TYPE_CATEGORY, self::TYPE_GROUP, self::TYPE_ITEM];

    protected $fillable = [
        'invoice_id',
        'parent_id',
        'type',
        'position',
        'label',
        'volume',
        'unit',
        'unit_price',
        'amount',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'volume' => 'float',
            'unit_price' => 'float',
            'amount' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<InvoiceItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function isLeaf(): bool
    {
        return $this->type === self::TYPE_ITEM;
    }
}
