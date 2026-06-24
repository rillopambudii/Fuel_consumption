<?php

namespace Tests\Unit;

use App\Services\Fuel\FuelAnomalyDetector;
use App\Services\Fuel\FuelBaselineFitter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Acceptance criteria PRD v1.1 §11 (Modul 1) — versi deterministik (tanpa noise
 * RNG) agar bebas-flake. Baseline detektor memakai konstanta reference langsung.
 */
class FuelAnomalyTest extends TestCase
{
    private const A = 30.0;
    private const B = 55.0;

    private function expected(float $rpm): float
    {
        $s = $rpm / 1000;

        return self::A + self::B * ($s * $s * $s);
    }

    /** Baseline reference untuk detektor (residual_mad realistis). */
    private function baseline(): array
    {
        return [
            'coef_a' => self::A,
            'coef_b' => self::B,
            'rpm_scale' => 1000,
            'residual_median' => 0.0,
            'residual_mad' => 6.0,
        ];
    }

    public function test_ac1_recovery_fit_on_curve(): void
    {
        $points = [];
        for ($i = 0; $i < 400; $i++) {
            $rpm = ($i % 200) * 10;        // 0..1990, termasuk banyak idle
            $points[] = ['rpm' => $rpm, 'fuel' => $this->expected($rpm)];
        }

        $b = (new FuelBaselineFitter())->fit($points);

        $this->assertEqualsWithDelta(self::A, $b['coef_a'], 0.01);
        $this->assertEqualsWithDelta(self::B, $b['coef_b'], 0.01);
        $this->assertEqualsWithDelta(1.0, $b['r_squared'], 1e-6);
    }

    public function test_ac2_normal_window_no_spike(): void
    {
        $series = [];
        for ($i = 0; $i < 10; $i++) {
            $rpm = 600 + $i * 130;
            $series[] = ['rpm' => $rpm, 'fuel' => $this->expected($rpm)];
        }

        $r = (new FuelAnomalyDetector())->evaluate($this->baseline(), $series);

        $this->assertFalse($r['spike']['detected']);
    }

    public function test_ac3_theft_at_idle(): void
    {
        $series = [];
        for ($i = 0; $i < 10; $i++) {
            $series[] = ['rpm' => 50 + $i * 6, 'fuel' => 130.0]; // rpm 50..104
        }

        $r = (new FuelAnomalyDetector())->evaluate($this->baseline(), $series);

        $this->assertTrue($r['spike']['detected']);
        $this->assertSame('idle', $r['spike']['regime']);
        $this->assertSame('pencurian/bunker', $r['spike']['likely']);
    }

    public function test_ac4_leak_at_cruise(): void
    {
        $series = [];
        for ($i = 0; $i < 10; $i++) {
            $rpm = 1400 + $i * 40;
            $series[] = ['rpm' => $rpm, 'fuel' => $this->expected($rpm) + 90.0];
        }

        $r = (new FuelAnomalyDetector())->evaluate($this->baseline(), $series);

        $this->assertTrue($r['spike']['detected']);
        $this->assertSame('cruise', $r['spike']['regime']);
        $this->assertSame('kebocoran', $r['spike']['likely']);
    }

    public function test_ac5_slow_drift_no_spike(): void
    {
        $series = [];
        for ($i = 0; $i < 60; $i++) {
            $rpm = 600 + ($i % 12) * 90;
            $series[] = ['rpm' => $rpm, 'fuel' => $this->expected($rpm) + 18.0];
        }

        $r = (new FuelAnomalyDetector())->evaluate($this->baseline(), $series);

        $this->assertTrue($r['drift']['detected']);
        $this->assertFalse($r['spike']['detected']);
    }

    public function test_ac6_sensor_faults_never_alarm(): void
    {
        $series = [];
        for ($i = 0; $i < 10; $i++) {
            $series[] = ['rpm' => $i % 2 ? -50 : 99999, 'fuel' => $i % 2 ? 99999 : -10];
        }

        $r = (new FuelAnomalyDetector())->evaluate($this->baseline(), $series);

        $this->assertFalse($r['spike']['detected']);
        $this->assertSame(10, $r['sensor_faults']);
    }

    public function test_ec1_zero_rpm_variance_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $points = array_fill(0, 150, ['rpm' => 1000, 'fuel' => 88.0]);
        (new FuelBaselineFitter())->fit($points);
    }

    public function test_ec3_too_few_samples_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $points = array_fill(0, 50, ['rpm' => 1000, 'fuel' => 88.0]);
        (new FuelBaselineFitter())->fit($points);
    }
}
