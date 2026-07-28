<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AdminLogService;
use App\Support\SearchFilterDto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\MasterData\App\Enums\PartyType;
use Modules\MasterData\App\Http\Controllers\Concerns\LogsMasterData;
use Modules\MasterData\App\Http\Requests\CustomerRequest;
use Modules\MasterData\App\Models\Customer;
use Modules\MasterData\App\Repositories\CustomerRepository;

class CustomerController extends Controller
{
    use LogsMasterData;

    private const string MODULE = 'master-customer';

    private const string ENTITY = 'pelanggan';

    public function __construct(
        private readonly CustomerRepository $repository,
        private readonly AdminLogService $adminLog,
    ) {}

    protected function logger(): AdminLogService
    {
        return $this->adminLog;
    }

    public function index(Request $request): Response
    {
        $dto = SearchFilterDto::fromRequest($request);

        return Inertia::render('master-data::Customer/index', [
            'data' => $this->repository->paginate($dto),
            'filters' => [
                'search' => $dto->search,
                'sort' => $dto->sort,
                'direction' => $dto->direction,
            ],
            'partyTypes' => PartyType::options(),
            'nextCode' => $this->repository->nextCode(),
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = $this->repository->create($request->validated());
        $this->logCreated($customer, self::ENTITY, self::MODULE);

        return back()->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $old = $customer->only(['code', 'name', 'is_active']);
        $this->repository->update($customer, $request->validated());
        $this->logUpdated($customer, $old, self::ENTITY, self::MODULE);

        return back()->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->logDeleted($customer, self::ENTITY, self::MODULE);
        $this->repository->delete($customer);

        return back()->with('success', 'Pelanggan berhasil dihapus.');
    }
}
