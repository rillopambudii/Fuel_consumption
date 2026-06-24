<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * §13.5 PRD v1.1 (Modul 2) — penyimpanan tren status korelasi sinyal.
 * Memungkinkan deteksi degradasi pelan via tren strength/pearson_r antar waktu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signal_correlations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->enum('signal_type', ['frequency', 'voltage']); // y yang diuji vs RPM
            $table->double('pearson_r')->nullable();               // null bila tak_tentu
            $table->double('r_squared')->nullable();
            $table->enum('strength', ['kuat', 'sedang', 'lemah', 'tidak_ada', 'tak_tentu']);
            $table->double('slope')->nullable();
            $table->double('y_cv_pct')->nullable();
            $table->unsignedInteger('sample_count');
            $table->timestamp('window_from')->nullable();
            $table->timestamp('window_to')->nullable();
            $table->timestamps();

            $table->index(['vessel_id', 'signal_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signal_correlations');
    }
};
