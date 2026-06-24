<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vessel extends Model
{
    protected $fillable = [
        'name', 'engine_count', 'engine_hp', 'rated_rpm',
        'idle_rpm', 'bsfc_k', 'fuel_price',
    ];

    protected $casts = [
        'engine_count' => 'integer',
        'engine_hp'    => 'integer',
        'rated_rpm'    => 'integer',
        'idle_rpm'     => 'integer',
        'bsfc_k'       => 'float',
        'fuel_price'   => 'integer',
    ];

    public function voyages(): HasMany
    {
        return $this->hasMany(Voyage::class);
    }

    public function fuelBaselines(): HasMany
    {
        return $this->hasMany(FuelBaseline::class);
    }

    /** Baseline aktif (maksimum satu per kapal, §9.1). */
    public function activeBaseline(): HasOne
    {
        return $this->hasOne(FuelBaseline::class)->where('is_active', true)->latestOfMany();
    }

    public function anomalyEvents(): HasMany
    {
        return $this->hasMany(FuelAnomalyEvent::class);
    }

    public function signalCorrelations(): HasMany
    {
        return $this->hasMany(SignalCorrelation::class);
    }

    /** Asumsi model dalam bentuk array siap pakai oleh FuelEstimator. */
    public function assumptions(): array
    {
        return [
            'engine_count' => $this->engine_count,
            'engine_hp'    => $this->engine_hp,
            'rated_rpm'    => $this->rated_rpm,
            'idle_rpm'     => $this->idle_rpm,
            'bsfc_k'       => $this->bsfc_k,
            'fuel_price'   => $this->fuel_price,
        ];
    }
}
