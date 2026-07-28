<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Repositories;

use App\Support\BaseRepository;
use App\Support\Concerns\HasSequentialCode;
use Modules\MasterData\App\Models\Customer;

class CustomerRepository extends BaseRepository
{
    use HasSequentialCode;

    private const string CODE_PREFIX = 'CUST-';

    protected function model(): string
    {
        return Customer::class;
    }

    /** Kode berikutnya, mis. CUST-001. */
    public function nextCode(): string
    {
        return $this->nextSequentialCode(self::CODE_PREFIX);
    }
}
