<?php

namespace Tests\Unit;

use App\Services\Signal\SignalCorrelationAnalyzer;
use PHPUnit\Framework\TestCase;

/**
 * Acceptance criteria PRD v1.1 §13.6 (Modul 2) — versi deterministik.
 */
class SignalCorrelationTest extends TestCase
{
    public function test_ac_cor_1_coupled_frequency_strong(): void
    {
        $pairs = [];
        for ($i = 0; $i < 400; $i++) {
            $x = 600 + $i * 3;                 // 600..1797
            $pairs[] = ['x' => $x, 'y' => (4 / 120) * $x]; // f = (P*N)/120, P=4
        }

        $r = (new SignalCorrelationAnalyzer())->analyze($pairs);

        $this->assertSame('kuat', $r['strength']);
        $this->assertSame('positif', $r['direction']);
        $this->assertEqualsWithDelta(1.0, $r['pearson_r'], 1e-6);
        $this->assertEqualsWithDelta(0.03333, $r['slope'], 1e-4);
        $this->assertTrue($r['correlated']);
    }

    public function test_ac_cor_2_regulated_voltage_indeterminate(): void
    {
        $pairs = [];
        for ($i = 0; $i < 400; $i++) {
            $pairs[] = ['x' => 600 + $i * 3, 'y' => 400.0]; // konstan (CV = 0)
        }

        $r = (new SignalCorrelationAnalyzer())->analyze($pairs);

        $this->assertSame('tak_tentu', $r['strength']);
        $this->assertNull($r['pearson_r']);
        $this->assertNotNull($r['slope']); // slope tetap dikembalikan (EC-COR-4)
    }

    public function test_ac_cor_4_avr_fault_voltage_follows_rpm(): void
    {
        // y = 380 + 0.02x → CV cukup besar (>1%), korelasi sempurna tanpa noise.
        $pairs = [];
        for ($i = 0; $i < 400; $i++) {
            $x = 600 + $i * 3;
            $pairs[] = ['x' => $x, 'y' => 380 + 0.02 * $x];
        }

        $r = (new SignalCorrelationAnalyzer())->analyze($pairs);

        $this->assertSame('kuat', $r['strength']);
        $this->assertTrue($r['correlated']);
        $this->assertEqualsWithDelta(1.0, $r['pearson_r'], 1e-6);
    }

    public function test_ac_cor_5_too_few_samples(): void
    {
        $pairs = [];
        for ($i = 0; $i < 20; $i++) {
            $pairs[] = ['x' => 600 + $i * 10, 'y' => 50 + $i];
        }

        $r = (new SignalCorrelationAnalyzer())->analyze($pairs);

        $this->assertSame('tak_tentu', $r['strength']);
        $this->assertStringContainsStringIgnoringCase('sampel', (string) $r['reason']);
    }

    public function test_clamp_keeps_r_in_range(): void
    {
        $pairs = [];
        for ($i = 0; $i < 50; $i++) {
            $x = $i;
            $pairs[] = ['x' => $x, 'y' => -2.5 * $x + 10]; // korelasi negatif sempurna
        }

        $r = (new SignalCorrelationAnalyzer())->analyze($pairs);

        $this->assertSame('negatif', $r['direction']);
        $this->assertGreaterThanOrEqual(-1.0, $r['pearson_r']);
        $this->assertLessThanOrEqual(1.0, $r['pearson_r']);
    }
}
