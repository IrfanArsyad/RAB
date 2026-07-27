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
use Modules\MasterData\App\Http\Controllers\Concerns\LogsMasterData;
use Modules\MasterData\App\Http\Requests\UnitRequest;
use Modules\MasterData\App\Models\Unit;
use Modules\MasterData\App\Repositories\UnitRepository;

class UnitController extends Controller
{
    use LogsMasterData;

    private const string MODULE = 'master-unit';

    private const string ENTITY = 'satuan';

    public function __construct(
        private readonly UnitRepository $repository,
        private readonly AdminLogService $adminLog,
    ) {}

    protected function logger(): AdminLogService
    {
        return $this->adminLog;
    }

    public function index(Request $request): Response
    {
        $dto = SearchFilterDto::fromRequest($request);

        return Inertia::render('master-data::Unit/index', [
            'data' => $this->repository->paginate($dto),
            'filters' => [
                'search' => $dto->search,
                'sort' => $dto->sort,
                'direction' => $dto->direction,
            ],
        ]);
    }

    public function store(UnitRequest $request): RedirectResponse
    {
        $unit = $this->repository->create($request->validated());
        $this->logCreated($unit, self::ENTITY, self::MODULE);

        return back()->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        $old = $unit->only(['code', 'name', 'is_active']);
        $this->repository->update($unit, $request->validated());
        $this->logUpdated($unit, $old, self::ENTITY, self::MODULE);

        return back()->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        // Satuan yang masih dipakai item tidak boleh hilang begitu saja:
        // baris RAB lama akan kehilangan konteks satuannya.
        if ($unit->items()->exists()) {
            return back()->with('error', 'Satuan masih dipakai oleh item dan tidak bisa dihapus.');
        }

        $this->logDeleted($unit, self::ENTITY, self::MODULE);
        $this->repository->delete($unit);

        return back()->with('success', 'Satuan berhasil dihapus.');
    }
}
