<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\SequentialCode;
use PHPUnit\Framework\TestCase;

class SequentialCodeTest extends TestCase
{
    public function test_it_starts_at_one_when_nothing_exists_yet(): void
    {
        $this->assertSame('CUST-001', SequentialCode::next('CUST-', null));
    }

    public function test_it_increments_the_last_sequence(): void
    {
        $this->assertSame('CUST-002', SequentialCode::next('CUST-', 'CUST-001'));
        $this->assertSame('CUST-100', SequentialCode::next('CUST-', 'CUST-099'));
    }

    /**
     * Inilah batas yang membuat penomoran berbasis urutan string rusak:
     * setelah 999, nomor harus melebar jadi 1000 dan tetap bertambah.
     */
    public function test_it_widens_past_the_padding_limit(): void
    {
        $this->assertSame('CUST-1000', SequentialCode::next('CUST-', 'CUST-999'));
        $this->assertSame('CUST-1001', SequentialCode::next('CUST-', 'CUST-1000'));
        $this->assertSame('CUST-10000', SequentialCode::next('CUST-', 'CUST-9999'));
    }

    public function test_it_supports_a_year_segment_in_the_prefix(): void
    {
        $this->assertSame('RAB-2026-001', SequentialCode::next('RAB-2026-', null));
        $this->assertSame('RAB-2026-013', SequentialCode::next('RAB-2026-', 'RAB-2026-012'));

        // Ganti tahun berarti ganti prefix, jadi urutannya mulai lagi dari awal.
        $this->assertSame('RAB-2027-001', SequentialCode::next('RAB-2027-', null));
    }

    public function test_it_ignores_codes_that_do_not_match_the_prefix(): void
    {
        $this->assertSame('CUST-001', SequentialCode::next('CUST-', 'SUP-042'));
    }

    public function test_it_ignores_non_numeric_suffixes(): void
    {
        $this->assertSame('CUST-001', SequentialCode::next('CUST-', 'CUST-ABC'));
        $this->assertSame('CUST-001', SequentialCode::next('CUST-', 'CUST-'));
    }

    public function test_padding_width_is_configurable(): void
    {
        $this->assertSame('INV-00001', SequentialCode::next('INV-', null, 5));
        $this->assertSame('INV-00043', SequentialCode::next('INV-', 'INV-00042', 5));
    }

    public function test_sequence_of_reads_the_numeric_part(): void
    {
        $this->assertSame(0, SequentialCode::sequenceOf('CUST-', null));
        $this->assertSame(7, SequentialCode::sequenceOf('CUST-', 'CUST-007'));
        $this->assertSame(1234, SequentialCode::sequenceOf('CUST-', 'CUST-1234'));
    }
}
