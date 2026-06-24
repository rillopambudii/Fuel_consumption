<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssumptionRequest;
use App\Http\Requests\TelemetryUploadRequest;
use App\Models\TelemetryPoint;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Services\FuelEstimator;
use App\Services\TelemetryParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FuelDashboardController extends Controller
{
    public function __construct(private FuelEstimator $estimator)
    {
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
        $voyage->load('vessel');
        $points = $voyage->pointArray();
        $a = $voyage->vessel->assumptions();

        return view('fuel.dashboard', [
            'voyage'   => $voyage,
            'points'   => $points,
            'a'        => $a,
            'estimate' => $this->estimator->estimate($points, $a),
        ]);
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
