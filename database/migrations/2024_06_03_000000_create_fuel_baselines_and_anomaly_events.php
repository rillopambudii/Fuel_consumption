<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * §9 PRD v1.1 — skema baseline (versioned) & event anomali.
 */
return new class extends Migration
{
    public function up(): void
    {
        // §9.1 — fuel_baselines (versioned; satu is_active per vessel).
        Schema::create('fuel_baselines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->double('coef_a');                     // beban idle/auxiliary
            $table->double('coef_b');                     // koefisien propeler
            $table->unsignedInteger('rpm_scale')->default(1000);
            $table->double('residual_median');            // untuk modified z-score
            $table->double('residual_mad');               // MAD residual (robust)
            $table->double('r_squared');                  // goodness-of-fit 0..1
            $table->timestamp('trained_from')->nullable();
            $table->timestamp('trained_to')->nullable();
            $table->unsignedInteger('sample_count');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['vessel_id', 'is_active']);
        });

        // §9.2 — fuel_anomaly_events (objek alert).
        Schema::create('fuel_anomaly_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fuel_baseline_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['spike', 'drift', 'sensor_fault']);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();    // null = masih berlangsung
            $table->double('peak_modified_z')->nullable();
            $table->double('mean_excess_pct')->nullable();
            $table->string('likely_cause')->nullable();   // pencurian/bunker, kebocoran, fouling
            $table->enum('status', ['open', 'acknowledged', 'resolved'])->default('open');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['vessel_id', 'status']);
            $table->index(['vessel_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_anomaly_events');
        Schema::dropIfExists('fuel_baselines');
    }
};
