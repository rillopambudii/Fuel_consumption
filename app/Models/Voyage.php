<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Voyage extends Model
{
    protected $fillable = [
        'vessel_id', 'label', 'recorded_on',
        'source_filename', 'point_count', 'duration_s', 'has_actual_fuel',
    ];

    protected $casts = [
        'recorded_on'     => 'date',
        'point_count'     => 'integer',
        'duration_s'      => 'integer',
        'has_actual_fuel' => 'boolean',
    ];

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function points(): HasMany
    {
        return $this->hasMany(TelemetryPoint::class)->orderBy('seq');
    }

    public function bunkerReconciliation(): HasOne
    {
        return $this->hasOne(BunkerReconciliation::class);
    }

    /** Titik telemetri dalam bentuk array ringan untuk estimator & front-end. */
    public function pointArray(): array
    {
        return $this->points()
            ->get(['seq', 'sec', 'speed_kt', 'rpm', 'fuel_lph', 'freq_hz', 'voltage_v'])
            ->map(fn ($p) => [
                't'   => sprintf('%02d:%02d:%02d', intdiv($p->sec, 3600), intdiv($p->sec % 3600, 60), $p->sec % 60),
                'sec' => (int) $p->sec,
                's'   => (float) $p->speed_kt,
                'r'   => (int) $p->rpm,
                'f'   => $p->fuel_lph === null ? null : (float) $p->fuel_lph,   // L/jam nyata
                'fz'  => $p->freq_hz === null ? null : (float) $p->freq_hz,     // frekuensi genset (Hz)
                'vt'  => $p->voltage_v === null ? null : (float) $p->voltage_v, // voltage genset (V)
            ])
            ->all();
    }
}
