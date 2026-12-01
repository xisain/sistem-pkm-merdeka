<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('absensi_pengaturan', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->time('jam_masuk')->default('07:30:00');
            $table->time('jam_pulang_senin_kamis')->default('16:00:00');
            $table->time('jam_pulang_jumat_sabtu_masuk')->default('11:30:00');
            $table->time('jam_pulang_jumat_sabtu_libur')->default('16:30:00');
            $table->time('jam_pulang_sabtu')->default('11:30:00');
            $table->unsignedSmallInteger('toleransi_terlambat_menit')->default(15);
            $table->time('batas_awal_masuk')->nullable();
            $table->time('batas_akhir_pulang')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_pengaturan');
    }
};
