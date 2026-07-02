<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan sounding tangki + bunker satu voyage. Angka L semua; sounding
 * diisi kru dari tabel ullage/dipstick, bunker dari nota pengisian.
 */
class BunkerReconciliation extends Model
{
    protected $fillable = ['voyage_id', 'tank_start_l', 'bunker_added_l', 'tank_end_l', 'note'];

    protected $casts = [
        'tank_start_l'   => 'float',
        'bunker_added_l' => 'float',
        'tank_end_l'     => 'float',
    ];

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }
}
