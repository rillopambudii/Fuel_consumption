<?php

namespace App\Services;

/**
 * FuelEstimator
 * ----------------------------------------------------------------------------
 * Sumber kebenaran perhitungan BBM (server-side).
 *
 * Model:
 *   BBM (L/jam) = jumlah_mesin x HP x (RPM / RPM_rated)^3 x bsfc_k
 *   - (RPM/RPM_rated)^3  -> fraksi beban via propeller law, di-clamp 0..1
 *   - bsfc_k             -> liter/HP/jam pada beban penuh (diesel ~0.20-0.21)
 *
 * CATATAN: ini satu-satunya tempat rumus didefinisikan. Render awal halaman
 * maupun perhitungan ulang live (endpoint POST /fuel/{voyage}/estimate)
 * memakai class yang sama, sehingga angka di front-end selalu otoritatif
 * dari server dan tidak ada risiko rumus "kembar" yang menyimpang.
 */
class FuelEstimator
{
    /** Laju BBM total semua mesin (liter/jam) untuk sebuah RPM. */
    public static function rate(int $rpm, array $a): float
    {
        $rated = max(1, (int) $a['rated_rpm']);
        $load  = ($rpm / $rated) ** 3;
        $load  = min(max($load, 0.0), 1.0);

        return $a['engine_count'] * $a['engine_hp'] * $load * $a['bsfc_k'];
    }

    /**
     * @param array $points  list of ['sec'=>int, 's'=>float, 'r'=>int, 't'=>string]
     * @param array $a       asumsi (lihat Vessel::assumptions())
     * @return array{series:array, totals:array, states:array}
     */
    public function estimate(array $points, array $a): array
    {
        $maxGap = (int) config('fuel.max_gap_seconds', 300);
        $sStop  = (int) config('fuel.states.stop_below', 200);
        $sCruise = (int) config('fuel.states.cruise_above', 1500);

        $n = count($points);
        $series = [];
        $cum = 0.0;
        $fuelL = 0.0;
        $distNm = 0.0;
        $totalSec = 0;
        $peak = 0.0;
        $maxRpm = 0;
        $maxSpeed = 0.0;
        $runRpmSum = 0;
        $runCount = 0;

        // Data BBM NYATA (flow-meter) bila tersedia di file.
        $hasActual = false;
        foreach ($points as $p) {
            if (($p['f'] ?? null) !== null) {
                $hasActual = true;
                break;
            }
        }
        $aCum = 0.0;
        $aFuelL = 0.0;
        $aPeak = 0.0;

        $states = [
            'Cruise'        => ['hours' => 0.0, 'fuel' => 0.0, 'dist' => 0.0],
            'Idle / Manuver' => ['hours' => 0.0, 'fuel' => 0.0, 'dist' => 0.0],
            'Stop'          => ['hours' => 0.0, 'fuel' => 0.0, 'dist' => 0.0],
        ];

        for ($i = 0; $i < $n; $i++) {
            $p = $points[$i];
            $rpm = (int) $p['r'];
            $spd = (float) $p['s'];

            $dt = $i < $n - 1 ? ((int) $points[$i + 1]['sec'] - (int) $p['sec']) : 0;
            if ($dt < 0) {
                $dt = 0;
            }
            if ($dt > $maxGap) {
                $dt = $maxGap;
            }

            $rate = self::rate($rpm, $a);
            $fuel = $rate * ($dt / 3600);
            $nm   = $spd * ($dt / 3600);
            $cum += $fuel;

            // Integrasi BBM nyata (L/jam dari file) memakai dt yang sama.
            $aRate = $p['f'] ?? null;
            if ($aRate !== null) {
                $aFuelL += $aRate * ($dt / 3600);
                $aPeak = max($aPeak, (float) $aRate);
            }
            $aCum += ($aRate ?? 0.0) * ($dt / 3600);

            $fuelL += $fuel;
            $distNm += $nm;
            $totalSec += $dt;
            $peak = max($peak, $rate);
            $maxRpm = max($maxRpm, $rpm);
            $maxSpeed = max($maxSpeed, $spd);
            if ($rpm > 0) {
                $runRpmSum += $rpm;
                $runCount++;
            }

            $key = $rpm < $sStop ? 'Stop' : ($rpm >= $sCruise ? 'Cruise' : 'Idle / Manuver');
            $states[$key]['hours'] += $dt / 3600;
            $states[$key]['fuel']  += $fuel;
            $states[$key]['dist']  += $nm;

            $series[] = [
                't'     => $p['t'],
                'hm'    => substr($p['t'], 0, 5),
                'r'     => $rpm,
                's'     => round($spd, 1),
                'rate'  => round($rate, 2),
                'cum'   => round($cum, 2),
                'arate' => $aRate !== null ? round((float) $aRate, 2) : null,
                'acum'  => $hasActual ? round($aCum, 2) : null,
            ];
        }

        $hours = $totalSec / 3600;

        // Selisih model vs data nyata (positif = model lebih boros dari kenyataan).
        $deltaPct = ($hasActual && $aFuelL > 0.0001) ? round((($fuelL - $aFuelL) / $aFuelL) * 100, 1) : null;

        $totals = [
            'fuel_l'    => round($fuelL, 1),
            'dist_nm'   => round($distNm, 2),
            'hours'     => round($hours, 2),
            'avg_rate'  => $hours > 0 ? round($fuelL / $hours, 1) : 0,
            'peak_rate' => round($peak, 1),
            'eff_lnm'   => $distNm > 0.05 ? round($fuelL / $distNm, 1) : null,
            'avg_rpm'   => $runCount > 0 ? (int) round($runRpmSum / $runCount) : 0,
            'max_rpm'   => $maxRpm,
            'max_speed' => round($maxSpeed, 1),
            'cost'      => (int) round($fuelL * $a['fuel_price']),

            // ---- Data BBM NYATA (null bila file tak punya kolom fuel) ----
            'has_actual'        => $hasActual,
            'actual_fuel_l'     => $hasActual ? round($aFuelL, 1) : null,
            'actual_avg_rate'   => $hasActual && $hours > 0 ? round($aFuelL / $hours, 1) : null,
            'actual_peak_rate'  => $hasActual ? round($aPeak, 1) : null,
            'actual_eff_lnm'    => $hasActual && $distNm > 0.05 ? round($aFuelL / $distNm, 1) : null,
            'actual_cost'       => $hasActual ? (int) round($aFuelL * $a['fuel_price']) : null,
            'delta_l'           => $hasActual ? round($fuelL - $aFuelL, 1) : null,
            'delta_pct'         => $deltaPct,
            'accuracy_pct'      => $deltaPct !== null ? max(0, round(100 - abs($deltaPct), 1)) : null,
        ];

        $stateList = [];
        foreach ($states as $name => $v) {
            $stateList[] = [
                'key'   => $name,
                'hours' => round($v['hours'], 2),
                'fuel'  => round($v['fuel'], 1),
                'dist'  => round($v['dist'], 2),
                'pct'   => $hours > 0 ? round(($v['hours'] / $hours) * 100) : 0,
            ];
        }

        return ['series' => $series, 'totals' => $totals, 'states' => $stateList];
    }
}
