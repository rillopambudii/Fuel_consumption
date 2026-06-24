<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
