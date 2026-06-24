<?php

namespace App\Console\Commands;

use App\Models\FuelBaseline;
use App\Models\Vessel;
use App\Services\Fuel\FuelBaselineFitter;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * §8.3 PRD v1.1 — penjadwalan fit baseline per kapal.
 *
 *   php artisan fuel:fit-baselines
 *   php artisan fuel:fit-baselines --vessel=12 --days=21
 *
 * Tanpa daemon (NFR-ENV-2): dijalankan via scheduler. Isolasi kegagalan
 * per-kapal (FR-CMD-5) — satu kapal gagal tidak menggagalkan batch.
 */
class FitFuelBaselines extends Command
{
    // FR-CMD-1 — signature.
    protected $signature = 'fuel:fit-baselines
        {--vessel= : ID kapal tertentu (default: semua kapal)}
        {--days=14 : Lebar jendela training dalam hari}';

    protected $description = 'Fit baseline propeller-law konsumsi BBM per kapal (PRD §8.3).';

    public function handle(FuelBaselineFitter $fitter): int
    {
        $days = max(1, (int) $this->option('days'));
        $to = Carbon::now();
        $from = $to->copy()->subDays($days);

        $vessels = Vessel::query()
            ->when($this->option('vessel'), fn ($q, $id) => $q->whereKey($id))
            ->get();

        if ($vessels->isEmpty()) {
            $this->warn('Tidak ada kapal yang cocok.');

            return self::SUCCESS;
        }

        $failures = 0;

        foreach ($vessels as $vessel) {
            // FR-CMD-5 — isolasi kegagalan per kapal.
            try {
                $this->fitVessel($fitter, $vessel, $from, $to);
            } catch (Throwable $e) {
                $failures++;
                report($e);
                $this->error(sprintf('[%s] gagal: %s', $vessel->name, $e->getMessage()));
            }
        }

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function fitVessel(FuelBaselineFitter $fitter, Vessel $vessel, Carbon $from, Carbon $to): void
    {
        // FR-CMD-2 — tarik telemetry kapal pada [from, to], urut waktu.
        // Skema aktual: telemetry_points (rpm, fuel_lph) via voyages (recorded_on).
        $rows = DB::table('telemetry_points as tp')
            ->join('voyages as v', 'v.id', '=', 'tp.voyage_id')
            ->where('v.vessel_id', $vessel->id)
            ->whereNotNull('v.recorded_on')
            ->whereBetween('v.recorded_on', [$from->toDateString(), $to->toDateString()])
            ->orderBy('v.recorded_on')
            ->orderBy('tp.seq')
            ->get(['tp.rpm', 'tp.fuel_lph']);

        $points = $rows->map(fn ($r) => [
            'rpm'  => $r->rpm,
            'fuel' => $r->fuel_lph,   // null bila voyage tanpa flow-meter → tersaring FR-FIT-1
        ])->all();

        $result = $fitter->fit($points);  // melempar bila sampel < MIN_SAMPLES / Sxx <= 0

        // FR-CMD-3 — swap atomik: hanya satu baseline aktif per kapal.
        DB::transaction(function () use ($vessel, $result, $from, $to) {
            FuelBaseline::where('vessel_id', $vessel->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            FuelBaseline::create([
                'vessel_id'       => $vessel->id,
                'coef_a'          => $result['coef_a'],
                'coef_b'          => $result['coef_b'],
                'rpm_scale'       => $result['rpm_scale'],
                'residual_median' => $result['residual_median'],
                'residual_mad'    => $result['residual_mad'],
                'r_squared'       => $result['r_squared'],
                'trained_from'    => $from,
                'trained_to'      => $to,
                'sample_count'    => $result['sample_count'],
                'is_active'       => true,
            ]);
        });

        // FR-CMD-4 — quality gate.
        $gate = $result['r_squared'] >= 0.7 ? 'OK' : 'RENDAH';
        $this->line(sprintf(
            '[%s] a=%.3f  b=%.3f  R²=%.4f  n=%d  → %s',
            $vessel->name,
            $result['coef_a'],
            $result['coef_b'],
            $result['r_squared'],
            $result['sample_count'],
            $gate,
        ));
    }
}
