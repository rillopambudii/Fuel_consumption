<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telemetry_points', function (Blueprint $table) {
            // Laju BBM NYATA dari file (selalu disimpan dalam L/jam), nullable bila
            // file tidak punya kolom fuel. Sumber kebenaran saat tersedia.
            $table->decimal('fuel_lph', 8, 2)->nullable()->after('rpm');
        });

        Schema::table('voyages', function (Blueprint $table) {
            // Penanda cepat: voyage ini punya data fuel nyata atau tidak.
            $table->boolean('has_actual_fuel')->default(false)->after('duration_s');
        });
    }

    public function down(): void
    {
        Schema::table('telemetry_points', function (Blueprint $table) {
            $table->dropColumn('fuel_lph');
        });
        Schema::table('voyages', function (Blueprint $table) {
            $table->dropColumn('has_actual_fuel');
        });
    }
};
