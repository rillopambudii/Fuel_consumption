<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedTinyInteger('engine_count')->default(2);
            $table->unsignedSmallInteger('engine_hp')->default(400);
            $table->unsignedSmallInteger('rated_rpm')->default(2300);
            $table->unsignedSmallInteger('idle_rpm')->default(1050);
            $table->decimal('bsfc_k', 5, 3)->default(0.210); // L per HP-jam @ full load
            $table->unsignedInteger('fuel_price')->default(13000); // Rp / liter
            $table->timestamps();
        });

        Schema::create('voyages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->date('recorded_on')->nullable();
            $table->string('source_filename')->nullable();
            $table->unsignedInteger('point_count')->default(0);
            $table->unsignedInteger('duration_s')->default(0);
            $table->timestamps();
        });

        Schema::create('telemetry_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voyage_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seq');                 // urutan dalam voyage
            $table->unsignedInteger('sec');                 // detik-dalam-hari
            $table->decimal('speed_kt', 5, 1)->default(0);  // knot
            $table->unsignedSmallInteger('rpm')->default(0);
            $table->index(['voyage_id', 'seq']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telemetry_points');
        Schema::dropIfExists('voyages');
        Schema::dropIfExists('vessels');
    }
};
