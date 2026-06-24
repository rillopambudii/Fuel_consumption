<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelemetryPoint extends Model
{
    public $timestamps = false;

    protected $fillable = ['voyage_id', 'seq', 'sec', 'speed_kt', 'rpm', 'fuel_lph', 'freq_hz', 'voltage_v'];

    protected $casts = [
        'seq'       => 'integer',
        'sec'       => 'integer',
        'speed_kt'  => 'float',
        'rpm'       => 'integer',
        'fuel_lph'  => 'float',
        'freq_hz'   => 'float',
        'voltage_v' => 'float',
    ];

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }
}
