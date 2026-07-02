<?php

namespace App\Services\Fuel;

use App\Models\Voyage;
use App\Services\Signal\SignalCorrelationAnalyzer;
use InvalidArgumentException;

/**
 * VoyageAnalyzer — analisis anomali BBM (PRD Modul 1) & korelasi sinyal
 * (PRD Modul 2) untuk satu voyage. Diekstrak dari FuelDashboardController
 * agar halaman dashboard dan laporan (HTML/Excel) memakai logika yang sama.
 */
final class VoyageAnalyzer
{
    public function __construct(
        private FuelBaselineFitter $fitter,
        private FuelAnomalyDetector $detector,
        private SignalCorrelationAnalyzer $analyzer,
    ) {
    }

    /**
     * Deteksi anomali BBM (PRD Modul 1) untuk voyage ini.
     *
     * Baseline diambil dari baseline aktif kapal (hasil `fuel:fit-baselines` /
     * tombol Fit ulang); bila belum ada, di-fit on-the-fly dari titik voyage
     * ini agar dashboard tetap informatif. Butuh data BBM nyata (flow-meter).
     *
     * @param array<int, array{t: string, sec: int, s: float, r: int, f: float|null}> $points
     */
    public function anomaly(Voyage $voyage, array $points): array
    {
        $hasFuel = (bool) array_filter($points, fn ($p) => ($p['f'] ?? null) !== null);
        if (! $hasFuel) {
            return [
                'available' => false,
                'reason'    => 'Deteksi anomali butuh data BBM nyata (flow-meter). Voyage ini tanpa kolom fuel.',
            ];
        }

        // URUT MENAIK waktu sesuai kontrak detektor (pointArray sudah urut seq).
        $series = array_map(fn ($p) => [
            'recorded_at' => $p['t'],
            'rpm'         => $p['r'],
            'fuel'        => $p['f'],
        ], $points);

        $active = $voyage->vessel->activeBaseline;
        $source = null;
        $rSquared = null;
        $sampleCount = null;

        if ($active) {
            $baseline = $active->toBaselineArray();
            $source = 'baseline aktif kapal';
            $rSquared = $active->r_squared;
            $sampleCount = $active->sample_count;
        } else {
            // Fallback: fit dari voyage ini (butuh ≥ MIN_SAMPLES titik fuel valid).
            try {
                $fit = $this->fitter->fit(array_map(
                    fn ($p) => ['rpm' => $p['r'], 'fuel' => $p['f']],
                    $points,
                ));
            } catch (InvalidArgumentException $e) {
                return [
                    'available' => false,
                    'reason'    => 'Baseline belum tersedia & voyage ini tak cukup untuk fit: '.$e->getMessage()
                        .' Jalankan: php artisan fuel:fit-baselines.',
                ];
            }
            $baseline = [
                'coef_a'          => $fit['coef_a'],
                'coef_b'          => $fit['coef_b'],
                'rpm_scale'       => $fit['rpm_scale'],
                'residual_median' => $fit['residual_median'],
                'residual_mad'    => $fit['residual_mad'],
            ];
            $source = 'fit dari voyage ini (baseline kapal belum tersedia)';
            $rSquared = $fit['r_squared'];
            $sampleCount = $fit['sample_count'];
        }

        $result = $this->detector->evaluate($baseline, $series);
        $totalFlagged = count(array_filter($result['readings'], fn ($r) => $r['flagged']));

        return [
            'available'     => true,
            'source'        => $source,
            'baseline'      => $baseline,
            'r_squared'     => $rSquared,
            'sample_count'  => $sampleCount,
            'reading_count' => count($series),
            'total_flagged' => $totalFlagged,
            'result'        => $result,
        ];
    }

    /**
     * Korelasi sinyal RPM ↔ frekuensi/voltage (PRD Modul 2, §13).
     *
     * x = RPM (acuan), y = sinyal yang diuji. Yang dipantau adalah PERUBAHAN
     * status korelasi dari ekspektasi (§13.5): frekuensi seharusnya KUAT
     * (terkopel), voltage seharusnya TAK_TENTU (diregulasi AVR).
     *
     * @param array<int, array{r: int, fz: float|null, vt: float|null}> $points
     */
    public function signals(array $points): array
    {
        $hasFreq = (bool) array_filter($points, fn ($p) => ($p['fz'] ?? null) !== null);
        $hasVolt = (bool) array_filter($points, fn ($p) => ($p['vt'] ?? null) !== null);

        if (! $hasFreq && ! $hasVolt) {
            return [
                'available' => false,
                'reason'    => 'Voyage ini tanpa data sinyal listrik (frekuensi/voltage genset).',
            ];
        }

        $signals = [];

        if ($hasFreq) {
            $r = $this->analyzer->analyze(array_map(
                fn ($p) => ['x' => $p['r'], 'y' => $p['fz']],
                $points,
            ));
            // §13.5 FR-COR-HEALTH-1 — frekuensi diharapkan KUAT.
            $r['expected'] = 'kuat';
            $r['alert'] = $r['strength'] !== 'kuat';
            $r['health'] = $r['alert']
                ? 'Korelasi RPM↔frekuensi melemah — periksa kopel mesin–genset atau sensor frekuensi.'
                : 'Frekuensi terkopel kuat ke RPM — kopel genset sehat.';
            $signals['frequency'] = $r;
        }

        if ($hasVolt) {
            $r = $this->analyzer->analyze(array_map(
                fn ($p) => ['x' => $p['r'], 'y' => $p['vt']],
                $points,
            ));
            // §13.5 FR-COR-HEALTH-2 — voltage diharapkan TAK_TENTU (diregulasi).
            $r['expected'] = 'tak_tentu';
            $r['alert'] = $r['correlated']; // naik ke kuat/sedang = AVR bermasalah
            $r['health'] = $r['alert']
                ? 'Voltage ikut bergerak dengan RPM — indikasi AVR/eksitasi bermasalah.'
                : 'Voltage stabil terlepas dari RPM — regulasi AVR sehat.';
            $signals['voltage'] = $r;
        }

        return ['available' => true, 'signals' => $signals];
    }
}
