<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Objek alert anomali BBM (§9.2). Siklus hidup (buka/tutup, transisi status)
 * adalah FW-3 — model & skema disiapkan lebih dulu.
 */
class FuelAnomalyEvent extends Model
{
    protected $fillable = [
        'vessel_id', 'fuel_baseline_id', 'type',
        'started_at', 'ended_at', 'peak_modified_z', 'mean_excess_pct',
        'likely_cause', 'status', 'notes',
    ];

    protected $casts = [
        'started_at'      => 'datetime',
        'ended_at'        => 'datetime',
        'peak_modified_z' => 'float',
        'mean_excess_pct' => 'float',
    ];

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function baseline(): BelongsTo
    {
        return $this->belongsTo(FuelBaseline::class, 'fuel_baseline_id');
    }
}
