<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_normalises_values_to_two_decimals(): void
    {
        $this->assertSame('0.00', Money::zero());
        $this->assertSame('0.00', Money::of(null));
        $this->assertSame('0.00', Money::of(''));
        $this->assertSame('1257523.00', Money::of(1257523));
        $this->assertSame('1257523.50', Money::of('1257523.5'));
    }

    public function test_it_accepts_indonesian_formatted_input(): void
    {
        $this->assertSame('1257523.50', Money::of('1.257.523,50'));
        $this->assertSame('418985332.00', Money::of('418.985.332'));
    }

    public function test_it_falls_back_to_zero_for_nonsense(): void
    {
        $this->assertSame('0.00', Money::of('bukan angka'));
    }

    public function test_addition_stays_exact_on_large_values(): void
    {
        // Nilai-nilai ini persis dari contoh RAB; dijumlah sebagai float,
        // hasilnya bisa meleset di digit terakhir.
        $total = Money::zero();
        foreach (['616960.00', '375000.00', '3209450.00', '3375480.00', '1746320.00', '7704172.00', '3600000.00', '2000000.00'] as $line) {
            $total = Money::add($total, $line);
        }

        $this->assertSame('22627382.00', $total);
    }

    public function test_repeated_cent_additions_do_not_drift(): void
    {
        $total = Money::zero();
        for ($i = 0; $i < 1000; $i++) {
            $total = Money::add($total, '0.01');
        }

        $this->assertSame('10.00', $total);
    }

    public function test_multiply_rounds_once_at_the_end(): void
    {
        // 20 m2 x 30.848 = 616.960
        $this->assertSame('616960.00', Money::multiply('30848', '20'));
        // Volume pecahan: 5,50 m' x 47.235 = 259.792,5
        $this->assertSame('259792.50', Money::multiply('47235', '5.50'));
        // Pembulatan setengah ke atas
        $this->assertSame('0.13', Money::multiply('0.25', '0.5'));
    }

    public function test_percent_of(): void
    {
        $this->assertSame('361696.00', Money::percentOf('3616960.00', '10'));
        $this->assertSame('358079.04', Money::percentOf('3255264.00', '11'));
        $this->assertSame('0.00', Money::percentOf('1000.00', '0'));
    }

    public function test_comparison_helpers(): void
    {
        $this->assertSame(-1, Money::compare('1.00', '2.00'));
        $this->assertSame(0, Money::compare('2.00', '2'));
        $this->assertSame(1, Money::compare('3.00', '2.00'));

        $this->assertSame('2.00', Money::max('1.00', '2.00'));
        $this->assertSame('1.00', Money::min('1.00', '2.00'));

        $this->assertTrue(Money::isZero('0'));
        $this->assertFalse(Money::isZero('0.01'));
    }

    public function test_subtraction_can_go_negative(): void
    {
        $this->assertSame('-500.00', Money::sub('500', '1000'));
    }
}
