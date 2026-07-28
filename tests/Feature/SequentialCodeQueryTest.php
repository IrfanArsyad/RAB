<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Invoice\App\Models\Invoice;
use Modules\Invoice\App\Services\InvoiceService;
use Modules\MasterData\App\Models\Customer;
use Modules\MasterData\App\Repositories\CustomerRepository;
use Modules\MasterData\App\Repositories\SupplierRepository;
use Tests\TestCase;

/**
 * Sisi database dari penomoran kode. Aturan pembentukan nomornya diuji
 * terpisah di Tests\Unit\SequentialCodeTest.
 */
class SequentialCodeQueryTest extends TestCase
{
    use RefreshDatabase;

    private function customers(): CustomerRepository
    {
        return app(CustomerRepository::class);
    }

    private function makeCustomer(string $code): Customer
    {
        return Customer::query()->create(['code' => $code, 'name' => 'Klien '.$code, 'type' => 'company']);
    }

    public function test_first_code_when_table_is_empty(): void
    {
        $this->assertSame('CUST-001', $this->customers()->nextCode());
    }

    public function test_it_continues_from_the_highest_existing_code(): void
    {
        $this->makeCustomer('CUST-001');
        $this->makeCustomer('CUST-002');

        $this->assertSame('CUST-003', $this->customers()->nextCode());
    }

    /**
     * Kalau pengurutan memakai string, `CUST-999` dianggap lebih besar daripada
     * `CUST-1000` dan penomoran macet di 1000 selamanya — setiap simpan
     * berikutnya ditolak constraint unique.
     */
    public function test_it_keeps_counting_past_the_padding_limit(): void
    {
        $this->makeCustomer('CUST-999');
        $this->assertSame('CUST-1000', $this->customers()->nextCode());

        $this->makeCustomer('CUST-1000');
        $this->assertSame('CUST-1001', $this->customers()->nextCode());

        $this->makeCustomer('CUST-1001');
        $this->assertSame('CUST-1002', $this->customers()->nextCode());
    }

    /**
     * Constraint unique pada kolom `code` tidak peduli soft delete, jadi kode
     * milik baris terhapus tetap harus dilewati.
     */
    public function test_it_skips_codes_taken_by_soft_deleted_rows(): void
    {
        $this->makeCustomer('CUST-001')->delete();

        $this->assertSame('CUST-002', $this->customers()->nextCode());
    }

    /**
     * Kode yang diketik manual tanpa pola angka tidak boleh membuat query
     * gagal saat nomor urutnya di-cast.
     */
    public function test_manually_typed_codes_do_not_break_the_query(): void
    {
        $this->makeCustomer('CUST-VIP');
        $this->makeCustomer('CUST-002');

        $this->assertSame('CUST-003', $this->customers()->nextCode());
    }

    public function test_prefixes_do_not_leak_between_entities(): void
    {
        $this->makeCustomer('CUST-005');

        // Prefix pemasok berbeda, jadi urutannya berdiri sendiri.
        $this->assertSame('SUP-001', app(SupplierRepository::class)->nextCode());
    }

    public function test_invoice_code_carries_the_current_year(): void
    {
        $year = now()->year;

        $this->assertSame("RAB-{$year}-001", app(InvoiceService::class)->nextCode());
    }

    public function test_invoice_sequence_restarts_each_year(): void
    {
        $year = now()->year;

        Invoice::query()->create([
            'code' => 'RAB-'.($year - 1).'-042',
            'title' => 'Proyek tahun lalu',
            'issue_date' => now()->subYear(),
        ]);

        // Tahun lalu sudah sampai 042, tapi tahun ini mulai lagi dari 001.
        $this->assertSame("RAB-{$year}-001", app(InvoiceService::class)->nextCode());
    }
}
