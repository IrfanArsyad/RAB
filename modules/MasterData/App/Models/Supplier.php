<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Models;

use App\Support\Traits\HasActiveScope;
use App\Support\Traits\Searchable;
use App\Support\Traits\SerializesDates;
use App\Support\Traits\Sortable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\MasterData\App\Enums\SupplierType;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property SupplierType $type
 * @property string|null $npwp
 * @property string|null $contact_person
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $city
 * @property int $payment_term_days
 * @property string|null $bank_name
 * @property string|null $bank_account
 * @property string|null $bank_account_name
 * @property string|null $notes
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Supplier extends Model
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
        'npwp',
        'contact_person',
        'phone',
        'email',
        'address',
        'city',
        'payment_term_days',
        'bank_name',
        'bank_account',
        'bank_account_name',
        'notes',
        'is_active',
    ];

    /** @var array<int, string> */
    protected array $searchable = ['code', 'name', 'contact_person', 'phone', 'email', 'city'];

    /** @var array<int, string> */
    protected array $sortable = ['code', 'name', 'type', 'city', 'is_active', 'created_at'];

    protected string $defaultSort = 'name';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SupplierType::class,
            'payment_term_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
