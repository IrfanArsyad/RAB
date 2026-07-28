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
use Modules\MasterData\App\Enums\SupplierType;
use Modules\MasterData\App\Http\Controllers\Concerns\LogsMasterData;
use Modules\MasterData\App\Http\Requests\SupplierRequest;
use Modules\MasterData\App\Models\Supplier;
use Modules\MasterData\App\Repositories\SupplierRepository;

class SupplierController extends Controller
{
    use LogsMasterData;

    private const string MODULE = 'master-supplier';

    private const string ENTITY = 'pemasok';

    public function __construct(
        private readonly SupplierRepository $repository,
        private readonly AdminLogService $adminLog,
    ) {}

    protected function logger(): AdminLogService
    {
        return $this->adminLog;
    }

    public function index(Request $request): Response
    {
        $dto = SearchFilterDto::fromRequest($request);
        $type = $request->string('type')->toString();

        return Inertia::render('master-data::Supplier/index', [
            'data' => $this->repository->paginate($dto, $this->repository->filteredByType($type)),
            'filters' => [
                'search' => $dto->search,
                'sort' => $dto->sort,
                'direction' => $dto->direction,
                'type' => $type !== '' ? $type : null,
            ],
            'supplierTypes' => SupplierType::options(),
            'nextCode' => $this->repository->nextCode(),
        ]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = $this->repository->create($request->validated());
        $this->logCreated($supplier, self::ENTITY, self::MODULE);

        return back()->with('success', 'Pemasok berhasil ditambahkan.');
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $old = $supplier->only(['code', 'name', 'is_active']);
        $this->repository->update($supplier, $request->validated());
        $this->logUpdated($supplier, $old, self::ENTITY, self::MODULE);

        return back()->with('success', 'Pemasok berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->logDeleted($supplier, self::ENTITY, self::MODULE);
        $this->repository->delete($supplier);

        return back()->with('success', 'Pemasok berhasil dihapus.');
    }
}
