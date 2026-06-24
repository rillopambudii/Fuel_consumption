<?php

namespace Database\Seeders;

use App\Models\TelemetryPoint;
use App\Models\Vessel;
use App\Services\FuelEstimator;
use Illuminate\Database\Seeder;

class SadewaSampleSeeder extends Seeder
{
    public function run(): void
    {
        $vessel = Vessel::firstOrCreate(
            ['name' => 'SADEWA 007'],
            config('fuel.defaults'),
        );

        $json = file_get_contents(__DIR__ . '/sadewa_sample.json');
        $raw = json_decode($json, true);

        $assume = config('fuel.defaults');
        $seq = 0;
        $points = array_map(function ($p) use ($assume, &$seq) {
            [$h, $m, $s] = array_pad(explode(':', $p['t']), 3, 0);
            $rpm = (int) $p['r'];

            // Flow BBM NYATA sintetis (CONTOH): laju model + variasi kecil & bias
            // agar dashboard bisa mendemokan perbandingan "model vs data nyata".
            // Pada file asli, nilai ini datang dari kolom fuel/flow-meter.
            $wiggle = 0.93 + 0.05 * sin($seq / 6.0) + 0.02 * cos($seq / 2.3);
            $fuel = $rpm > 0 ? round(FuelEstimator::rate($rpm, $assume) * $wiggle, 2) : 0.0;
            $seq++;

            return [
                'sec' => ((int) $h) * 3600 + ((int) $m) * 60 + (int) $s,
                's'   => (float) $p['s'],
                'r'   => $rpm,
                'f'   => $fuel,
            ];
        }, $raw);

        $span = (int) end($points)['sec'] - (int) $points[0]['sec'];

        $voyage = $vessel->voyages()->create([
            'label'           => 'Sample 31 Mar 2024 (08:22–12:00)',
            'recorded_on'     => '2024-03-31',
            'source_filename' => 'sample',
            'point_count'     => count($points),
            'duration_s'      => max(0, $span),
            'has_actual_fuel' => true,
        ]);

        $rowSeq = 0;
        $rows = array_map(fn ($p) => [
            'voyage_id' => $voyage->id,
            'seq'       => $rowSeq++,
            'sec'       => $p['sec'],
            'speed_kt'  => $p['s'],
            'rpm'       => $p['r'],
            'fuel_lph'  => $p['f'],
        ], $points);

        foreach (array_chunk($rows, 1000) as $chunk) {
            TelemetryPoint::insert($chunk);
        }
    }
}
