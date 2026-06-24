<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssumptionRequest;
use App\Http\Requests\TelemetryUploadRequest;
use App\Models\TelemetryPoint;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Services\Fuel\FuelAnomalyDetector;
use App\Services\Fuel\FuelBaselineFitter;
use App\Services\FuelEstimator;
use App\Services\Signal\SignalCorrelationAnalyzer;
use App\Services\TelemetryParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class FuelDashboardController extends Controller
{
    public function __construct(
        private FuelEstimator $estimator,
        private FuelBaselineFitter $fitter,
        private FuelAnomalyDetector $detector,
        private SignalCorrelationAnalyzer $analyzer,
    ) {
    }

    /** Halaman utama: tampilkan voyage terakhir, atau empty-state + uploader. */
    public function index()
    {
        $voyage = Voyage::with('vessel')->latest('id')->first();

        if ($voyage) {
            return redirect()->route('fuel.show', $voyage);
        }

        return view('fuel.dashboard', [
            'voyage'   => null,
            'points'   => [],
            'a'        => config('fuel.defaults'),
            'estimate' => ['series' => [], 'totals' => [], 'states' => []],
        ]);
    }

    /** Dashboard untuk satu voyage; estimasi awal dihitung di server. */
    public function show(Voyage $voyage)
    {
        $voyage->load('vessel', 'vessel.activeBaseline');
        $points = $voyage->pointArray();
        $a = $voyage->vessel->assumptions();

        return view('fuel.dashboard', [
            'voyage'   => $voyage,
            'points'   => $points,
            'a'        => $a,
            'estimate' => $this->estimator->estimate($points, $a),
            'anomaly'  => $this->anomalyAnalysis($voyage, $points),
            'signals'  => $this->signalAnalysis($points),
            'voyages'  => Voyage::orderByDesc('id')->get(['id', 'label', 'source_filename']),
        ]);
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
    private function signalAnalysis(array $points): array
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

    /**
     * Deteksi anomali BBM (PRD Modul 1) untuk voyage ini.
     *
     * Baseline diambil dari baseline aktif kapal (hasil `fuel:fit-baselines`);
     * bila belum ada, di-fit on-the-fly dari titik voyage ini agar dashboard
     * tetap informatif. Butuh data BBM nyata (flow-meter) — residual = fuel
     * nyata − ekspektasi(rpm); tanpa fuel nyata tak ada yang bisa dideteksi.
     *
     * @param array<int, array{t: string, sec: int, s: float, r: int, f: float|null}> $points
     */
    private function anomalyAnalysis(Voyage $voyage, array $points): array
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

    /** Terima file, parse di server, simpan, lalu arahkan ke dashboard. */
    public function upload(TelemetryUploadRequest $request, TelemetryParser $parser): RedirectResponse
    {
        try {
            // File diproses dari path sementara, tidak disimpan permanen.
            $points = $parser->parse($request->file('file')->getRealPath());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $vessel = Vessel::firstOrCreate(
            ['name' => $request->input('vessel_name') ?: 'SADEWA 007'],
            config('fuel.defaults'),
        );

        $span = (int) end($points)['sec'] - (int) $points[0]['sec'];
        $hasActual = (bool) array_filter($points, fn ($p) => ($p['f'] ?? null) !== null);

        $voyage = DB::transaction(function () use ($vessel, $request, $points, $span, $hasActual) {
            $voyage = $vessel->voyages()->create([
                'label'           => pathinfo($request->file('file')->getClientOriginalName(), PATHINFO_FILENAME),
                'recorded_on'     => $request->input('recorded_on'),
                'source_filename' => $request->file('file')->getClientOriginalName(),
                'point_count'     => count($points),
                'duration_s'      => max(0, $span),
                'has_actual_fuel' => $hasActual,
            ]);

            $seq = 0;
            $rows = array_map(fn ($p) => [
                'voyage_id' => $voyage->id,
                'seq'       => $seq++,
                'sec'       => $p['sec'],
                'speed_kt'  => $p['s'],
                'rpm'       => $p['r'],
                'fuel_lph'  => $p['f'] ?? null,
            ], $points);

            foreach (array_chunk($rows, 1000) as $chunk) {
                TelemetryPoint::insert($chunk);
            }

            return $voyage;
        });

        return redirect()
            ->route('fuel.show', $voyage)
            ->with('status', 'Data berhasil diunggah dan dihitung.');
    }

    /** Hitung ulang estimasi untuk asumsi baru (live preview, tanpa menyimpan). */
    public function estimate(Voyage $voyage, AssumptionRequest $request): JsonResponse
    {
        return response()->json(
            $this->estimator->estimate($voyage->pointArray(), $request->validated())
        );
    }

    /** Simpan asumsi sebagai default vessel. */
    public function saveAssumptions(Vessel $vessel, AssumptionRequest $request): RedirectResponse
    {
        $vessel->update($request->validated());

        return back()->with('status', 'Asumsi mesin disimpan.');
    }
}
