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
        Schema::table('master_pegawai', function (Blueprint $table): void {
            $table->string('shift_tim', 20)->nullable()->change();
        });

        Schema::table('absensi_pengaturan', function (Blueprint $table): void {
            $table->time('jam_masuk_kader_pustu')->default('07:30:00')->after('jam_pulang_sabtu');
            $table->time('jam_pulang_kader_pustu')->default('12:00:00')->after('jam_masuk_kader_pustu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensi_pengaturan', function (Blueprint $table): void {
            $table->dropColumn([
                'jam_masuk_kader_pustu',
                'jam_pulang_kader_pustu',
            ]);
        });

        Schema::table('master_pegawai', function (Blueprint $table): void {
            $table->string('shift_tim', 10)->nullable()->change();
        });
    }
};
