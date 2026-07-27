<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Models;

use App\Models\User;
use App\Support\Traits\Searchable;
use App\Support\Traits\SerializesDates;
use App\Support\Traits\Sortable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $title
 * @property string|null $client_name
 * @property string|null $client_address
 * @property string|null $location
 * @property Carbon|null $issue_date
 * @property string $discount_type
 * @property float $discount_value
 * @property float $tax_percent
 * @property float $subtotal
 * @property float $discount_amount
 * @property float $tax_amount
 * @property float $total
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Collection<int, InvoiceItem> $items
 * @property User|null $creator
 */
class Invoice extends Model
{
    use Searchable;
    use SerializesDates;
    use SoftDeletes;
    use Sortable;

    public const string DISCOUNT_AMOUNT = 'amount';

    public const string DISCOUNT_PERCENT = 'percent';

    protected $fillable = [
        'code',
        'title',
        'client_name',
        'client_address',
        'location',
        'issue_date',
        'discount_type',
        'discount_value',
        'tax_percent',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total',
        'created_by',
    ];

    /** @var array<int, string> */
    protected array $searchable = ['code', 'title', 'client_name', 'location'];

    /** @var array<int, string> */
    protected array $sortable = ['code', 'title', 'client_name', 'issue_date', 'total', 'created_at'];

    protected string $defaultSort = 'created_at';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'discount_value' => 'float',
            'tax_percent' => 'float',
            'subtotal' => 'float',
            'discount_amount' => 'float',
            'tax_amount' => 'float',
            'total' => 'float',
        ];
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
