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
use Modules\MasterData\App\Http\Requests\ItemCategoryRequest;
use Modules\MasterData\App\Models\ItemCategory;
use Modules\MasterData\App\Repositories\ItemCategoryRepository;

class ItemCategoryController extends Controller
{
    use LogsMasterData;

    private const string MODULE = 'master-item-category';

    private const string ENTITY = 'kategori item';

    public function __construct(
        private readonly ItemCategoryRepository $repository,
        private readonly AdminLogService $adminLog,
    ) {}

    protected function logger(): AdminLogService
    {
        return $this->adminLog;
    }

    public function index(Request $request): Response
    {
        $dto = SearchFilterDto::fromRequest($request);

        return Inertia::render('master-data::ItemCategory/index', [
            'data' => $this->repository->paginate($dto),
            'filters' => [
                'search' => $dto->search,
                'sort' => $dto->sort,
                'direction' => $dto->direction,
            ],
        ]);
    }

    public function store(ItemCategoryRequest $request): RedirectResponse
    {
        $category = $this->repository->create($request->validated());
        $this->logCreated($category, self::ENTITY, self::MODULE);

        return back()->with('success', 'Kategori item berhasil ditambahkan.');
    }

    public function update(ItemCategoryRequest $request, ItemCategory $itemCategory): RedirectResponse
    {
        $old = $itemCategory->only(['code', 'name', 'is_active']);
        $this->repository->update($itemCategory, $request->validated());
        $this->logUpdated($itemCategory, $old, self::ENTITY, self::MODULE);

        return back()->with('success', 'Kategori item berhasil diperbarui.');
    }

    public function destroy(ItemCategory $itemCategory): RedirectResponse
    {
        if ($itemCategory->items()->exists()) {
            return back()->with('error', 'Kategori masih dipakai oleh item dan tidak bisa dihapus.');
        }

        $this->logDeleted($itemCategory, self::ENTITY, self::MODULE);
        $this->repository->delete($itemCategory);

        return back()->with('success', 'Kategori item berhasil dihapus.');
    }
}
