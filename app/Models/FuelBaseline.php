<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Baseline propeller-law per kapal (§9.1). Maksimum satu baris is_active = true
 * per vessel (invarian aplikatif dijaga oleh FitFuelBaselines, FR-CMD-3).
 */
class FuelBaseline extends Model
{
    protected $fillable = [
        'vessel_id', 'coef_a', 'coef_b', 'rpm_scale',
        'residual_median', 'residual_mad', 'r_squared',
        'trained_from', 'trained_to', 'sample_count', 'is_active',
    ];

    protected $casts = [
        'coef_a'          => 'float',
        'coef_b'          => 'float',
        'rpm_scale'       => 'integer',
        'residual_median' => 'float',
        'residual_mad'    => 'float',
        'r_squared'       => 'float',
        'trained_from'    => 'datetime',
        'trained_to'      => 'datetime',
        'sample_count'    => 'integer',
        'is_active'       => 'boolean',
    ];

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function anomalyEvents(): HasMany
    {
        return $this->hasMany(FuelAnomalyEvent::class);
    }

    /** Bentuk array yang dikonsumsi FuelAnomalyDetector::evaluate(). */
    public function toBaselineArray(): array
    {
        return [
            'coef_a'          => $this->coef_a,
            'coef_b'          => $this->coef_b,
            'rpm_scale'       => $this->rpm_scale,
            'residual_median' => $this->residual_median,
            'residual_mad'    => $this->residual_mad,
        ];
    }
}
