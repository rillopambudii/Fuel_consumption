<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul 2 (§13) — sinyal listrik genset per pembacaan: frekuensi (Hz) & voltage (V).
 * Nullable: telemetry tanpa sumber sinyal tetap valid (lihat catatan genset terpisah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telemetry_points', function (Blueprint $table) {
            $table->decimal('freq_hz', 6, 2)->nullable()->after('fuel_lph');
            $table->decimal('voltage_v', 7, 2)->nullable()->after('freq_hz');
        });
    }

    public function down(): void
    {
        Schema::table('telemetry_points', function (Blueprint $table) {
            $table->dropColumn(['freq_hz', 'voltage_v']);
        });
    }
};
