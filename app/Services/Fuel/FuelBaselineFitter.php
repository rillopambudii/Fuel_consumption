<?php

namespace App\Services\Fuel;

use InvalidArgumentException;

/**
 * FuelBaselineFitter — §8.1 PRD v1.1
 * ----------------------------------------------------------------------------
 * Fit baseline konsumsi BBM per kapal dengan pendekatan *propeller law*:
 *
 *     fuel_expected = coef_a + coef_b * (rpm / RPM_SCALE)^3
 *
 * Murni PHP (NFR-ENV-1) — tanpa ekstensi/library numerik, agar jalan di shared
 * hosting (InfinityFree). Seluruh konstanta WAJIB persis seperti §7.1.
 */
final class FuelBaselineFitter
{
    /** §7.1 — penskalaan RPM sebelum dipangkatkan 3. */
    public const RPM_SCALE = 1000;

    /** §7.1 — minimal sampel valid agar baseline dipercaya. */
    public const MIN_SAMPLES = 100;

    /** §7.1 — ambang modified z-score untuk buang outlier saat refit. */
    public const TRIM_Z = 3.5;

    /** §7.1 — batas fisik penyaring sampah sensor. */
    public const MAX_PLAUSIBLE_RPM = 5000;
    public const MAX_PLAUSIBLE_FUEL = 5000;

    /** §7.4 — faktor konsistensi MAD & lantai skala. */
    private const MAD_CONSISTENCY = 0.6745;
    private const SCALE_FLOOR = 1e-6;

    /**
     * @param array<int, array{rpm: float|int|null, fuel: float|int|null}> $points
     * @return array{
     *   coef_a: float, coef_b: float, rpm_scale: int,
     *   residual_median: float, residual_mad: float,
     *   r_squared: float, sample_count: int
     * }
     */
    public function fit(array $points): array
    {
        // FR-FIT-1 — saring sampah sensor (nilai mustahil, bukan outlier statistik).
        $clean = $this->filterPlausible($points);

        // FR-FIT-2 — guard sampel.
        if (count($clean) < self::MIN_SAMPLES) {
            throw new InvalidArgumentException(sprintf(
                'Sampel valid tidak cukup untuk fit baseline: %d valid, minimal %d.',
                count($clean),
                self::MIN_SAMPLES,
            ));
        }

        // FR-FIT-3 — transformasi ke (x, y).
        [$xs, $ys] = $this->toXy($clean);

        // FR-FIT-4 — OLS pass 1.
        [$a, $b] = $this->ols($xs, $ys);

        // FR-FIT-5 — robust pass (sekali): buang outlier via modified z-score.
        $residuals = [];
        $n = count($xs);
        for ($i = 0; $i < $n; $i++) {
            $residuals[$i] = $ys[$i] - ($a + $b * $xs[$i]);
        }
        $median = $this->median($residuals);
        $scale = $this->robustScale($residuals, $median);

        $keepX = [];
        $keepY = [];
        for ($i = 0; $i < $n; $i++) {
            $z = self::MAD_CONSISTENCY * abs($residuals[$i] - $median) / $scale;
            if ($z <= self::TRIM_Z) {
                $keepX[] = $xs[$i];
                $keepY[] = $ys[$i];
            }
        }

        // FR-FIT-6 — fallback: jangan paksa buang bila tersisa terlalu sedikit.
        if (count($keepX) < self::MIN_SAMPLES) {
            $keepX = $xs;
            $keepY = $ys;
        }

        // FR-FIT-7 — OLS pass 2 pada set tersisa.
        [$a2, $b2] = $this->ols($keepX, $keepY);

        $m = count($keepX);
        $finalResiduals = [];
        for ($i = 0; $i < $m; $i++) {
            $finalResiduals[$i] = $keepY[$i] - ($a2 + $b2 * $keepX[$i]);
        }
        $residualMedian = $this->median($finalResiduals);
        $residualMad = $this->mad($finalResiduals, $residualMedian);

        // FR-FIT-8 — goodness-of-fit.
        $rSquared = $this->rSquared($keepX, $keepY, $a2, $b2);

        return [
            'coef_a' => $a2,
            'coef_b' => $b2,
            'rpm_scale' => self::RPM_SCALE,
            'residual_median' => $residualMedian,
            'residual_mad' => $residualMad,
            'r_squared' => $rSquared,
            'sample_count' => $m,
        ];
    }

    /**
     * FR-FIT-1 — buang titik bernilai mustahil.
     *
     * @param array<int, array{rpm: float|int|null, fuel: float|int|null}> $points
     * @return array<int, array{rpm: float, fuel: float}>
     */
    private function filterPlausible(array $points): array
    {
        $out = [];
        foreach ($points as $p) {
            $rpm = $p['rpm'] ?? null;
            $fuel = $p['fuel'] ?? null;

            if ($rpm === null || $fuel === null) {
                continue;
            }

            $rpm = (float) $rpm;
            $fuel = (float) $fuel;

            if (! is_finite($rpm) || ! is_finite($fuel)) {
                continue;
            }
            if ($rpm < 0 || $fuel < 0) {
                continue;
            }
            if ($rpm > self::MAX_PLAUSIBLE_RPM || $fuel > self::MAX_PLAUSIBLE_FUEL) {
                continue;
            }

            $out[] = ['rpm' => $rpm, 'fuel' => $fuel];
        }

        return $out;
    }

    /**
     * FR-FIT-3 — x = (rpm / RPM_SCALE)^3, y = fuel.
     *
     * @param array<int, array{rpm: float, fuel: float}> $points
     * @return array{0: array<int, float>, 1: array<int, float>}
     */
    private function toXy(array $points): array
    {
        $xs = [];
        $ys = [];
        foreach ($points as $p) {
            $scaled = $p['rpm'] / self::RPM_SCALE;
            $xs[] = $scaled * $scaled * $scaled;
            $ys[] = $p['fuel'];
        }

        return [$xs, $ys];
    }

    /**
     * OLS sederhana: b = Sxy / Sxx, a = meanY - b*meanX (FR-FIT-4).
     *
     * @param array<int, float> $xs
     * @param array<int, float> $ys
     * @return array{0: float, 1: float}  [a, b]
     */
    private function ols(array $xs, array $ys): array
    {
        $n = count($xs);
        $meanX = array_sum($xs) / $n;
        $meanY = array_sum($ys) / $n;

        $sxx = 0.0;
        $sxy = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dx = $xs[$i] - $meanX;
            $sxx += $dx * $dx;
            $sxy += $dx * ($ys[$i] - $meanY);
        }

        if ($sxx <= 0) {
            throw new InvalidArgumentException(
                'RPM tanpa variasi (Sxx <= 0): tidak bisa fit kurva propeler.'
            );
        }

        $b = $sxy / $sxx;
        $a = $meanY - $b * $meanX;

        return [$a, $b];
    }

    /**
     * FR-FIT-8 — r_squared = 1 - ssRes/ssTot, di-clamp >= 0; 0.0 bila ssTot <= 0.
     *
     * @param array<int, float> $xs
     * @param array<int, float> $ys
     */
    private function rSquared(array $xs, array $ys, float $a, float $b): float
    {
        $n = count($ys);
        $meanY = array_sum($ys) / $n;

        $ssRes = 0.0;
        $ssTot = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $res = $ys[$i] - ($a + $b * $xs[$i]);
            $ssRes += $res * $res;
            $dy = $ys[$i] - $meanY;
            $ssTot += $dy * $dy;
        }

        if ($ssTot <= 0) {
            return 0.0;
        }

        return max(0.0, 1.0 - $ssRes / $ssTot);
    }

    /**
     * FR-FIT-9 — skala robust: MAD = median(|x - median|); fallback ke mean
     * absolute deviation bila MAD = 0; lantai akhir max(..., 1e-6).
     *
     * @param array<int, float> $values
     */
    private function robustScale(array $values, float $median): float
    {
        $mad = $this->mad($values, $median);

        if ($mad <= 0.0) {
            // Fallback: mean absolute deviation (data terlalu seragam/flatline).
            $sum = 0.0;
            foreach ($values as $v) {
                $sum += abs($v - $median);
            }
            $mad = count($values) > 0 ? $sum / count($values) : 0.0;
        }

        return max($mad, self::SCALE_FLOOR);
    }

    /**
     * MAD mentah = median(|x - median|). Bisa 0 bila data flatline.
     *
     * @param array<int, float> $values
     */
    private function mad(array $values, float $median): float
    {
        $dev = [];
        foreach ($values as $v) {
            $dev[] = abs($v - $median);
        }

        return $this->median($dev);
    }

    /**
     * @param array<int, float> $values
     */
    private function median(array $values): float
    {
        $n = count($values);
        if ($n === 0) {
            return 0.0;
        }

        sort($values);
        $mid = intdiv($n, 2);

        if ($n % 2 === 1) {
            return $values[$mid];
        }

        return ($values[$mid - 1] + $values[$mid]) / 2.0;
    }
}
