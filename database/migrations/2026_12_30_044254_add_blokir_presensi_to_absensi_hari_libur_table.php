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
        Schema::table('absensi_hari_libur', function (Blueprint $table): void {
            $table->boolean('blokir_presensi')->default(true)->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensi_hari_libur', function (Blueprint $table): void {
            $table->dropColumn('blokir_presensi');
        });
    }
};
