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
        Schema::table('absensi_pengaturan', function (Blueprint $table): void {
            $table->boolean('wajib_selfie')->default(false);
            $table->unsignedSmallInteger('maks_akurasi_gps_meter')->nullable();
            $table->boolean('blokir_multi_akun_perangkat')->default(false);
            $table->boolean('wajib_wifi_kantor')->default(false);
            $table->text('daftar_ip_kantor')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensi_pengaturan', function (Blueprint $table): void {
            $table->dropColumn([
                'wajib_selfie',
                'maks_akurasi_gps_meter',
                'blokir_multi_akun_perangkat',
                'wajib_wifi_kantor',
                'daftar_ip_kantor',
            ]);
        });
    }
};
