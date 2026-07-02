<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rekonsiliasi bunker per voyage — menutup lingkaran anti-pencurian:
 * ekspektasi sisa tangki = sounding awal + bunker masuk − konsumsi voyage,
 * lalu dibandingkan dengan sounding akhir yang dibaca kru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bunker_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voyage_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('tank_start_l', 10, 1);              // sounding tangki sebelum berangkat
            $table->decimal('bunker_added_l', 10, 1)->default(0); // BBM diisi/dibeli selama voyage
            $table->decimal('tank_end_l', 10, 1);                // sounding tangki setelah tiba
            $table->string('note', 191)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bunker_reconciliations');
    }
};
