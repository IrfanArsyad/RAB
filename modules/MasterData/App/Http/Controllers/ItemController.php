<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AdminLogService;
use App\Support\Money;
use App\Support\SearchFilterDto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\MasterData\App\Enums\ItemType;
use Modules\MasterData\App\Http\Controllers\Concerns\LogsMasterData;
use Modules\MasterData\App\Http\Requests\ItemRequest;
use Modules\MasterData\App\Models\Item;
use Modules\MasterData\App\Models\ItemCategory;
use Modules\MasterData\App\Models\Unit;
use Modules\MasterData\App\Repositories\ItemRepository;

class ItemController extends Controller
{
    use LogsMasterData;

    private const string MODULE = 'master-item';

    private const string ENTITY = 'item';

    public function __construct(
        private readonly ItemRepository $repository,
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
        $categoryId = $request->string('item_category_id')->toString();

        $query = $this->repository->listQuery([
            'type' => $type,
            'item_category_id' => $categoryId,
        ]);

        return Inertia::render('master-data::Item/index', [
            'data' => $this->repository->paginate($dto, $query),
            'filters' => [
                'search' => $dto->search,
                'sort' => $dto->sort,
                'direction' => $dto->direction,
                'type' => $type !== '' ? $type : null,
                'item_category_id' => $categoryId !== '' ? (int) $categoryId : null,
            ],
            'itemTypes' => ItemType::options(),
            'categories' => ItemCategory::query()->active()->orderBy('name')->get(['id', 'name']),
            'units' => Unit::query()->active()->orderBy('order')->get(['id', 'code', 'name']),
            'nextCode' => $this->repository->nextCode(),
        ]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $item = $this->repository->create($this->normalise($request->validated()));
        $this->logCreated($item, self::ENTITY, self::MODULE);

        return back()->with('success', 'Item berhasil ditambahkan.');
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $old = $item->only(['code', 'name', 'is_active']);
        $this->repository->update($item, $this->normalise($request->validated()));
        $this->logUpdated($item, $old, self::ENTITY, self::MODULE);

        return back()->with('success', 'Item berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        $this->logDeleted($item, self::ENTITY, self::MODULE);
        $this->repository->delete($item);

        return back()->with('success', 'Item berhasil dihapus.');
    }

    /**
     * Harga dilewatkan sebagai string berskala tetap, bukan float (ADR-002).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalise(array $data): array
    {
        $data['base_price'] = Money::of($data['base_price'] ?? null);

        return $data;
    }
}
