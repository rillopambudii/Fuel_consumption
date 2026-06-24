<?php

namespace App\Services\Signal;

/**
 * SignalCorrelationAnalyzer — §13.4 PRD v1.1 (Modul 2)
 * ----------------------------------------------------------------------------
 * Uji korelasi linear RPM (x) ↔ sinyal listrik genset (y = frekuensi/voltage).
 * Untuk regresi linear sederhana berlaku R² = r². Yang dipantau adalah
 * PERUBAHAN STATUS korelasi terhadap ekspektasi (§13.5), bukan nilai r mentah.
 *
 * VARIANCE GUARD (§13.2): bila y nyaris konstan (mis. voltage diregulasi AVR),
 * Pearson r jadi tidak stabil → kembalikan 'tak_tentu', BUKAN r palsu.
 *
 * Murni PHP. Konstanta WAJIB persis seperti §13.3.
 */
final class SignalCorrelationAnalyzer
{
    /** §13.3 — minimal pasangan sampel valid. */
    public const MIN_SAMPLES = 30;

    /** §13.3 — CV y minimal (1%); di bawahnya y dianggap efektif konstan. */
    public const CV_MIN = 0.01;

    /** §13.3 — ambang klasifikasi |r|. */
    public const STRONG = 0.9;
    public const MODERATE = 0.7;
    public const WEAK = 0.4;

    /**
     * @param array<int, array{x: float|int|null, y: float|int|null}> $pairs
     * @return array{
     *   n: int, pearson_r: float|null, r_squared: float|null,
     *   slope: float|null, intercept: float|null,
     *   x_std: float|null, y_std: float|null, y_cv_pct: float|null,
     *   strength: string, direction: string, correlated: bool,
     *   equation: string|null, reason: string|null
     * }
     */
    public function analyze(array $pairs): array
    {
        // FR-COR-1 — saring null / tidak finite.
        $xs = [];
        $ys = [];
        foreach ($pairs as $p) {
            $x = $p['x'] ?? null;
            $y = $p['y'] ?? null;
            if ($x === null || $y === null) {
                continue;
            }
            $x = (float) $x;
            $y = (float) $y;
            if (! is_finite($x) || ! is_finite($y)) {
                continue;
            }
            $xs[] = $x;
            $ys[] = $y;
        }

        $n = count($xs);

        // FR-COR-2 — guard sampel (informatif, tidak melempar).
        if ($n < self::MIN_SAMPLES) {
            return $this->result(
                n: $n,
                strength: 'tak_tentu',
                reason: sprintf('Sampel kurang: %d valid, minimal %d.', $n, self::MIN_SAMPLES),
            );
        }

        // FR-COR-3 — statistik.
        $meanX = array_sum($xs) / $n;
        $meanY = array_sum($ys) / $n;

        $sxx = 0.0;
        $syy = 0.0;
        $sxy = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dx = $xs[$i] - $meanX;
            $dy = $ys[$i] - $meanY;
            $sxx += $dx * $dx;
            $syy += $dy * $dy;
            $sxy += $dx * $dy;
        }

        $xStd = sqrt($sxx / $n);
        $yStd = sqrt($syy / $n);
        $cv = abs($meanY) > 0 ? $yStd / abs($meanY) : INF;
        $cvPct = is_finite($cv) ? $cv * 100.0 : null;

        // FR-COR-4 — guard 1 (x tanpa varians).
        if ($sxx <= 0) {
            return $this->result(
                n: $n,
                strength: 'tak_tentu',
                xStd: $xStd,
                yStd: $yStd,
                yCvPct: $cvPct,
                reason: 'x tanpa varians (Sxx <= 0): regresi tak terdefinisi.',
            );
        }

        // FR-COR-5 — regresi.
        $slope = $sxy / $sxx;
        $intercept = $meanY - $slope * $meanX;

        // FR-COR-6 — guard 2 (y efektif konstan). Slope tetap dikembalikan,
        // pearson_r = null (EC-COR-4: slope tanpa korelasi tak boleh ditafsirkan).
        if ($syy <= 0 || $cv < self::CV_MIN) {
            return $this->result(
                n: $n,
                strength: 'tak_tentu',
                slope: $slope,
                intercept: $intercept,
                xStd: $xStd,
                yStd: $yStd,
                yCvPct: $cvPct,
                equation: $this->equation($slope, $intercept),
                reason: sprintf(
                    'y efektif konstan (CV = %.3f%% < %.2f%%): korelasi tak_tentu.',
                    $cvPct ?? 0.0,
                    self::CV_MIN * 100,
                ),
            );
        }

        // FR-COR-7 — Pearson, klem ke [-1, 1].
        $r = $sxy / sqrt($sxx * $syy);
        $r = max(-1.0, min(1.0, $r));

        // FR-COR-8 — klasifikasi.
        $abs = abs($r);
        if ($abs >= self::STRONG) {
            $strength = 'kuat';
        } elseif ($abs >= self::MODERATE) {
            $strength = 'sedang';
        } elseif ($abs >= self::WEAK) {
            $strength = 'lemah';
        } else {
            $strength = 'tidak_ada';
        }

        if ($r > 0) {
            $direction = 'positif';
        } elseif ($r < 0) {
            $direction = 'negatif';
        } else {
            $direction = 'tidak_ada';
        }

        $correlated = in_array($strength, ['kuat', 'sedang'], true);

        return $this->result(
            n: $n,
            pearsonR: $r,
            rSquared: $r * $r,
            slope: $slope,
            intercept: $intercept,
            xStd: $xStd,
            yStd: $yStd,
            yCvPct: $cvPct,
            strength: $strength,
            direction: $direction,
            correlated: $correlated,
            equation: $this->equation($slope, $intercept),
            reason: null,
        );
    }

    /**
     * FR-COR-9 — "y = {slope}·x ± |{intercept}|".
     */
    private function equation(float $slope, float $intercept): string
    {
        $sign = $intercept >= 0 ? '+' : '-';

        return sprintf('y = %.5f·x %s %.5f', $slope, $sign, abs($intercept));
    }

    /**
     * Pembentuk kontrak return yang konsisten.
     */
    private function result(
        int $n,
        ?float $pearsonR = null,
        ?float $rSquared = null,
        ?float $slope = null,
        ?float $intercept = null,
        ?float $xStd = null,
        ?float $yStd = null,
        ?float $yCvPct = null,
        string $strength = 'tak_tentu',
        string $direction = 'tidak_ada',
        bool $correlated = false,
        ?string $equation = null,
        ?string $reason = null,
    ): array {
        return [
            'n' => $n,
            'pearson_r' => $pearsonR === null ? null : round($pearsonR, 6),
            'r_squared' => $rSquared === null ? null : round($rSquared, 6),
            'slope' => $slope === null ? null : round($slope, 6),
            'intercept' => $intercept === null ? null : round($intercept, 6),
            'x_std' => $xStd === null ? null : round($xStd, 6),
            'y_std' => $yStd === null ? null : round($yStd, 6),
            'y_cv_pct' => $yCvPct === null ? null : round($yCvPct, 4),
            'strength' => $strength,
            'direction' => $direction,
            'correlated' => $correlated,
            'equation' => $equation,
            'reason' => $reason,
        ];
    }
}
