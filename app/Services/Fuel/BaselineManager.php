<?php

namespace App\Services\Fuel;

use App\Models\FuelBaseline;
use App\Models\Vessel;
use Illuminate\Support\Facades\DB;

/**
 * BaselineManager — fit ulang baseline dari UI (non-teknis).
 * ----------------------------------------------------------------------------
 * Berbeda dengan `fuel:fit-baselines` (jendela tanggal `recorded_on`, cocok
 * untuk scheduler), tombol "Fit ulang" memakai SELURUH telemetri kapal yang
 * punya data BBM nyata — voyage hasil upload dashboard sering tanpa
 * `recorded_on`, sehingga jendela tanggal akan kosong.
 *
 * Swap atomik sama dengan FR-CMD-3: maksimum satu baseline aktif per kapal.
 */
final class BaselineManager
{
    public function __construct(private FuelBaselineFitter $fitter)
    {
    }

    /**
     * Fit dari semua titik telemetri kapal, aktifkan hasilnya.
     *
     * @throws \InvalidArgumentException bila sampel valid < MIN_SAMPLES / RPM tanpa variasi
     */
    public function refit(Vessel $vessel): FuelBaseline
    {
        $rows = DB::table('telemetry_points as tp')
            ->join('voyages as v', 'v.id', '=', 'tp.voyage_id')
            ->where('v.vessel_id', $vessel->id)
            ->orderBy('tp.voyage_id')
            ->orderBy('tp.seq')
            ->get(['tp.rpm', 'tp.fuel_lph']);

        $result = $this->fitter->fit(
            $rows->map(fn ($r) => ['rpm' => $r->rpm, 'fuel' => $r->fuel_lph])->all()
        );

        // Jendela training informatif: rentang recorded_on voyage (bila ada).
        $range = $vessel->voyages()->whereNotNull('recorded_on')
            ->selectRaw('MIN(recorded_on) as dari, MAX(recorded_on) as sampai')->first();

        return DB::transaction(function () use ($vessel, $result, $range) {
            FuelBaseline::where('vessel_id', $vessel->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            return FuelBaseline::create([
                'vessel_id'       => $vessel->id,
                'coef_a'          => $result['coef_a'],
                'coef_b'          => $result['coef_b'],
                'rpm_scale'       => $result['rpm_scale'],
                'residual_median' => $result['residual_median'],
                'residual_mad'    => $result['residual_mad'],
                'r_squared'       => $result['r_squared'],
                'trained_from'    => $range?->dari,
                'trained_to'      => $range?->sampai ?? now(),
                'sample_count'    => $result['sample_count'],
                'is_active'       => true,
            ]);
        });
    }
}
