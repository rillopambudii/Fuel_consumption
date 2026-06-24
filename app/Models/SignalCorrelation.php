<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tren status korelasi sinyal RPM ↔ frekuensi/voltage (§13.5).
 */
class SignalCorrelation extends Model
{
    protected $fillable = [
        'vessel_id', 'signal_type', 'pearson_r', 'r_squared',
        'strength', 'slope', 'y_cv_pct', 'sample_count',
        'window_from', 'window_to',
    ];

    protected $casts = [
        'pearson_r'    => 'float',
        'r_squared'    => 'float',
        'slope'        => 'float',
        'y_cv_pct'     => 'float',
        'sample_count' => 'integer',
        'window_from'  => 'datetime',
        'window_to'    => 'datetime',
    ];

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }
}
