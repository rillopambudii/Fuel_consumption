<?php

namespace App\Services;

use App\Models\Voyage;
use App\Services\Fuel\BunkerReconciler;
use App\Services\Fuel\VoyageAnalyzer;

/**
 * ReportBuilder — satu sumber data laporan voyage.
 * ----------------------------------------------------------------------------
 * Menghitung ulang seluruh isi laporan di server (estimasi, rincian langkah
 * perhitungan, anomali, sinyal, rekonsiliasi bunker) sehingga halaman cetak
 * dan export Excel selalu memakai angka yang sama dengan dashboard.
 */
final class ReportBuilder
{
    public function __construct(
        private FuelEstimator $estimator,
        private VoyageAnalyzer $analyzer,
        private BunkerReconciler $reconciler,
    ) {
    }

    /**
     * @return array{
     *   voyage: Voyage, a: array, estimate: array, calc: array,
     *   anomaly: array, signals: array, bunker: array|null,
     *   generated_at: \Illuminate\Support\Carbon
     * }
     */
    public function build(Voyage $voyage): array
    {
        $voyage->load('vessel', 'vessel.activeBaseline', 'bunkerReconciliation');
        $points = $voyage->pointArray();
        $a = $voyage->vessel->assumptions();
        $estimate = $this->estimator->estimate($points, $a);

        return [
            'voyage'       => $voyage,
            'a'            => $a,
            'estimate'     => $estimate,
            'calc'         => $this->calcSteps(count($points), $estimate['totals'], $a),
            'anomaly'      => $this->analyzer->anomaly($voyage, $points),
            'signals'      => $this->analyzer->signals($points),
            'bunker'       => $this->bunker($voyage, $estimate['totals']),
            'generated_at' => now(),
        ];
    }

    /**
     * Rekonsiliasi bunker voyage ini (null bila kru belum mengisi sounding).
     * Konsumsi memakai data nyata flow-meter bila ada; estimasi model bila tidak.
     *
     * @param array $totals hasil FuelEstimator::estimate()['totals']
     */
    public function bunker(Voyage $voyage, array $totals): ?array
    {
        $rec = $voyage->bunkerReconciliation;
        if (! $rec) {
            return null;
        }

        $hasActual = (bool) ($totals['has_actual'] ?? false);
        $consumed = (float) ($hasActual ? $totals['actual_fuel_l'] : $totals['fuel_l']);

        return [
            'input'           => $rec,
            'consumed_l'      => round($consumed, 1),
            'consumed_source' => $hasActual ? 'data nyata (flow-meter)' : 'estimasi model RPM',
            'result'          => $this->reconciler->evaluate(
                $rec->tank_start_l,
                $rec->bunker_added_l,
                $rec->tank_end_l,
                $consumed,
            ),
        ];
    }

    /**
     * Angka pendukung "Rincian Perhitungan" versi server — cermin renderCalc()
     * di dashboard, dipakai laporan cetak & Excel.
     */
    private function calcSteps(int $n, array $totals, array $a): array
    {
        $rated = max(1, (int) $a['rated_rpm']);
        $load = min(max((($totals['avg_rpm'] ?? 0) / $rated) ** 3, 0.0), 1.0);

        return [
            'n'            => $n,
            'cadence_s'    => $n > 1 ? (int) round(($totals['hours'] ?? 0) * 3600 / ($n - 1)) : 0,
            'max_gap_s'    => (int) config('fuel.max_gap_seconds', 300),
            'load_frac'    => round($load, 3),
            'example_rate' => round($a['engine_count'] * $a['engine_hp'] * $load * $a['bsfc_k'], 1),
        ];
    }
}
