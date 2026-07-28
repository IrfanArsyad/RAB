<?php

declare(strict_types=1);

namespace Modules\Invoice\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AdminLogService;
use App\Support\SearchFilterDto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Invoice\App\Http\Requests\StoreInvoiceRequest;
use Modules\Invoice\App\Http\Requests\UpdateInvoiceRequest;
use Modules\Invoice\App\Models\Invoice;
use Modules\Invoice\App\Repositories\InvoiceRepository;
use Modules\Invoice\App\Services\InvoiceService;

class InvoiceController extends Controller
{
    private const string MODULE = 'invoice';

    public function __construct(
        private readonly InvoiceService $service,
        private readonly InvoiceRepository $repository,
        private readonly AdminLogService $logger,
    ) {}

    public function index(Request $request): Response
    {
        $dto = SearchFilterDto::fromRequest($request);

        return Inertia::render('invoice::index', [
            'data' => $this->repository->paginate($dto, $this->repository->listQuery()),
            'filters' => [
                'search' => $dto->search,
                'sort' => $dto->sort,
                'direction' => $dto->direction,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('invoice::create', [
            'units' => $this->units(),
            'nextCode' => $this->service->nextCode(),
        ]);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->service->create($request->validated(), $request->user()?->getKey());

        $this->logger->log(
            'created',
            "Membuat invoice {$invoice->code}",
            $invoice,
            [],
            $invoice->only(['code', 'title', 'total']),
            self::MODULE,
        );

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Invoice berhasil dibuat.');
    }

    public function show(Invoice $invoice): Response
    {
        $this->repository->withItems($invoice);

        return Inertia::render('invoice::show', [
            'invoice' => $this->payload($invoice),
        ]);
    }

    public function edit(Invoice $invoice): Response
    {
        $this->repository->withItems($invoice);

        return Inertia::render('invoice::edit', [
            'invoice' => $this->payload($invoice),
            'units' => $this->units(),
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $old = $invoice->only(['code', 'title', 'total']);
        $invoice = $this->service->update($invoice, $request->validated());

        $this->logger->log(
            'updated',
            "Mengubah invoice {$invoice->code}",
            $invoice,
            $old,
            $invoice->only(['code', 'title', 'total']),
            self::MODULE,
        );

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Invoice berhasil diperbarui.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $invoice->delete();

        $this->logger->log('deleted', "Menghapus invoice {$invoice->code}", $invoice, [], [], self::MODULE);

        return redirect()
            ->route('invoices.index')
            ->with('success', 'Invoice berhasil dihapus.');
    }

    /**
     * Halaman khusus cetak: tanpa AppLayout, gaya diatur `@media print`
     * di assets/css/invoice.css.
     */
    public function print(Invoice $invoice): Response
    {
        $this->repository->withItems($invoice);

        return Inertia::render('invoice::print', [
            'invoice' => $this->payload($invoice),
            'company' => [
                'name' => setting('app.name', config('app.name')),
                'tagline' => setting('app.tagline'),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'code' => $invoice->code,
            'title' => $invoice->title,
            'client_name' => $invoice->client_name,
            'client_address' => $invoice->client_address,
            'location' => $invoice->location,
            'issue_date' => $invoice->issue_date?->format('Y-m-d'),
            'discount_type' => $invoice->discount_type,
            'discount_value' => $invoice->discount_value,
            'tax_percent' => $invoice->tax_percent,
            'subtotal' => $invoice->subtotal,
            'discount_amount' => $invoice->discount_amount,
            'tax_amount' => $invoice->tax_amount,
            'total' => $invoice->total,
            'created_by' => $invoice->creator?->name,
            'created_at' => $invoice->created_at?->format('Y-m-d H:i:s'),
            'items' => $this->service->tree($invoice),
        ];
    }

    /**
     * Satuan yang ditawarkan sebagai saran di kolom SATUAN. Bebas diketik
     * manual, daftar ini hanya mempercepat input yang paling sering dipakai.
     *
     * @return array<int, string>
     */
    private function units(): array
    {
        return ['m2', 'm3', "m'", 'm', 'kg', 'bh', 'unit', 'set', 'ls', 'titik', 'rit', 'bln', 'hari', 'org', 'pcs', 'lbr', 'zak'];
    }
}
