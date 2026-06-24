<?php

namespace App\Services\Fuel;

/**
 * FuelAnomalyDetector — §8.2 PRD v1.1
 * ----------------------------------------------------------------------------
 * Dua detektor di atas residual `fuel - expected(rpm)`:
 *   - SPIKE  : lonjakan mendadak (k-of-n modified z-score) → pencurian/kebocoran.
 *   - DRIFT  : kenaikan pelan & bertahan (EWMA vs sebaran) → fouling.
 *
 * Pembacaan sensor rusak dikeluarkan (sensor_faults), TIDAK pernah dialarmkan
 * (FR-DET-10). Murni PHP. Konstanta WAJIB persis seperti §7.2.
 */
final class FuelAnomalyDetector
{
    /** §7.2 — ambang modified z-score (sisi tinggi). */
    public const Z_THRESHOLD = 3.5;

    /** §7.2 — jumlah pembacaan terakhir untuk evaluasi spike. */
    public const WINDOW_N = 10;

    /** §7.2 — butuh k dari n agar spike dianggap nyata. */
    public const SPIKE_K = 5;

    /** §7.2 — di bawah ini dianggap idle/manuver. */
    public const IDLE_RPM = 200;

    /** §7.2 — faktor pemulusan EWMA (kecil = lambat, untuk drift). */
    public const EWMA_ALPHA = 0.05;

    /** §7.2 — EWMA residual > 1.5x sebaran normal → indikasi drift. */
    public const DRIFT_SIGMA = 1.5;

    /** §7.2 — batas fisik penyaring sampah sensor. */
    public const MAX_PLAUSIBLE_RPM = 5000;
    public const MAX_PLAUSIBLE_FUEL = 5000;

    /** §7.4 — faktor konsistensi MAD & epsilon ekspektasi. */
    private const MAD_CONSISTENCY = 0.6745;
    private const EXPECTED_EPSILON = 1e-6;

    /**
     * @param array{coef_a: float|int, coef_b: float|int, rpm_scale: int|float,
     *              residual_median: float|int, residual_mad: float|int} $baseline
     * @param array<int, array{recorded_at?: string, rpm: float|int|null, fuel: float|int|null}> $series
     *        URUT MENAIK waktu.
     * @return array{
     *   window: int, sensor_faults: int, mean_excess_pct: float|null,
     *   spike: array, drift: array, readings: array<int, array>
     * }
     */
    public function evaluate(array $baseline, array $series): array
    {
        $coefA = (float) $baseline['coef_a'];
        $coefB = (float) $baseline['coef_b'];
        $rpmScale = (float) ($baseline['rpm_scale'] ?? 1000);
        $residualMedian = (float) $baseline['residual_median'];
        $residualMad = (float) $baseline['residual_mad'];

        $readings = [];
        $sensorFaults = 0;

        $ewma = null;            // FR-DET-5 — hanya pembacaan valid.
        $excessSum = 0.0;        // untuk mean_excess_pct
        $excessCount = 0;
        $expectedSum = 0.0;      // untuk meanExpected (drift)
        $validCount = 0;

        foreach ($series as $row) {
            $rpmRaw = $row['rpm'] ?? null;
            $fuelRaw = $row['fuel'] ?? null;
            $rpm = $rpmRaw === null ? NAN : (float) $rpmRaw;
            $fuel = $fuelRaw === null ? NAN : (float) $fuelRaw;

            // FR-DET-1 — cek sensor rusak.
            $fault = $this->isSensorFault($rpm, $fuel);

            // FR-DET-2 — ekspektasi.
            if (! is_finite($rpm)) {
                $expected = $coefA;
            } elseif ($rpm < 0) {
                $expected = $coefA;
            } else {
                $scaled = $rpm / $rpmScale;
                $expected = $coefA + $coefB * ($scaled * $scaled * $scaled);
            }

            // FR-DET-3 — residual & modified z-score.
            $residual = is_finite($fuel) ? $fuel - $expected : NAN;
            $z = null;
            if ($residualMad > 0 && is_finite($residual)) {
                $z = self::MAD_CONSISTENCY * ($residual - $residualMedian) / $residualMad;
            }

            // FR-DET-4 — excess persen.
            $excessPct = null;
            if ($expected > self::EXPECTED_EPSILON && is_finite($residual)) {
                $excessPct = $residual / $expected * 100.0;
            }

            // FR-DET-5/10 — EWMA & agregat hanya dari pembacaan valid.
            if (! $fault) {
                if ($ewma === null) {
                    $ewma = $residual;
                } else {
                    $ewma = self::EWMA_ALPHA * $residual + (1 - self::EWMA_ALPHA) * $ewma;
                }
                $expectedSum += $expected;
                $validCount++;
                if ($excessPct !== null) {
                    $excessSum += $excessPct;
                    $excessCount++;
                }
            } else {
                $sensorFaults++;
            }

            // FR-DET-6 — flag.
            $flagged = (! $fault) && ($z !== null) && ($z > self::Z_THRESHOLD);

            $readings[] = [
                'recorded_at' => $row['recorded_at'] ?? null,
                'rpm' => is_finite($rpm) ? $rpm : null,
                'fuel' => is_finite($fuel) ? $fuel : null,
                'expected' => round($expected, 4),
                'residual' => is_finite($residual) ? round($residual, 4) : null,
                'modified_z' => $z === null ? null : round($z, 4),
                'excess_pct' => $excessPct === null ? null : round($excessPct, 2),
                'ewma' => $ewma === null ? null : round($ewma, 4),
                'sensor_fault' => $fault,
                'flagged' => $flagged,
            ];
        }

        $meanExpected = $validCount > 0 ? $expectedSum / $validCount : 0.0;
        $meanExcessPct = $excessCount > 0 ? $excessSum / $excessCount : null;

        return [
            'window' => count($series),
            'sensor_faults' => $sensorFaults,
            'mean_excess_pct' => $meanExcessPct === null ? null : round($meanExcessPct, 2),
            'spike' => $this->detectSpike($readings),
            'drift' => $this->detectDrift($readings, $ewma, $residualMad, $meanExpected),
            'readings' => $readings,
        ];
    }

    /**
     * FR-DET-1 — true bila nilai mustahil (sampah sensor).
     */
    private function isSensorFault(float $rpm, float $fuel): bool
    {
        if (! is_finite($rpm) || ! is_finite($fuel)) {
            return true;
        }
        if ($rpm < 0 || $fuel < 0) {
            return true;
        }
        if ($rpm > self::MAX_PLAUSIBLE_RPM || $fuel > self::MAX_PLAUSIBLE_FUEL) {
            return true;
        }

        return false;
    }

    /**
     * FR-DET-7/8 — k-of-n spike + klasifikasi regime.
     *
     * @param array<int, array> $readings
     */
    private function detectSpike(array $readings): array
    {
        // FR-DET-7 — ambil WINDOW_N pembacaan terakhir.
        $window = array_slice($readings, -self::WINDOW_N);

        $flagged = array_values(array_filter($window, fn ($r) => $r['flagged']));
        $count = count($flagged);
        $detected = $count >= self::SPIKE_K;

        $peakZ = null;
        $idleFlagged = 0;
        foreach ($flagged as $r) {
            if ($r['modified_z'] !== null && ($peakZ === null || $r['modified_z'] > $peakZ)) {
                $peakZ = $r['modified_z'];
            }
            if ($r['rpm'] !== null && $r['rpm'] <= self::IDLE_RPM) {
                $idleFlagged++;
            }
        }

        $regime = null;
        $likely = null;
        $idleRatio = null;

        if ($detected) {
            $idleRatio = $count > 0 ? $idleFlagged / $count : 0.0;
            // FR-DET-8 — klasifikasi.
            if ($idleRatio >= 0.6) {
                $regime = 'idle';
                $likely = 'pencurian/bunker';
            } elseif ($idleRatio <= 0.2) {
                $regime = 'cruise';
                $likely = 'kebocoran';
            } else {
                $regime = 'mixed';
                $likely = 'perlu_investigasi';
            }
        }

        return [
            'detected' => $detected,
            'flagged_count' => $count,
            'window_size' => count($window),
            'idle_ratio' => $idleRatio === null ? null : round($idleRatio, 4),
            'regime' => $regime,
            'likely' => $likely,
            'peak_z' => $peakZ,
        ];
    }

    /**
     * FR-DET-9 — EWMA residual vs sebaran setara-sigma.
     *
     * @param array<int, array> $readings
     */
    private function detectDrift(array $readings, ?float $ewma, float $residualMad, float $meanExpected): array
    {
        $sigmaEquiv = $residualMad > 0 ? $residualMad / self::MAD_CONSISTENCY : 0.0;

        $detected = $ewma !== null
            && $sigmaEquiv > 0
            && $ewma > self::DRIFT_SIGMA * $sigmaEquiv;

        $ewmaExcessPct = null;
        if ($ewma !== null && $meanExpected > self::EXPECTED_EPSILON) {
            $ewmaExcessPct = $ewma / $meanExpected * 100.0;
        }

        return [
            'detected' => $detected,
            'ewma' => $ewma === null ? null : round($ewma, 4),
            'sigma_equiv' => round($sigmaEquiv, 4),
            'threshold' => round(self::DRIFT_SIGMA * $sigmaEquiv, 4),
            'ewma_excess_pct' => $ewmaExcessPct === null ? null : round($ewmaExcessPct, 2),
            'likely' => $detected ? 'fouling' : null,
        ];
    }
}
