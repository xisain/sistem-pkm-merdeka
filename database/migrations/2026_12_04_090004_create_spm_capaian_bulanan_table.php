<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('spm_capaian_bulanan', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('indikator_id')->constrained('spm_indikator')->cascadeOnDelete();
            $table->smallInteger('tahun');
            $table->smallInteger('bulan');
            $table->integer('jumlah_dilayani')->default(0);
            $table->text('kendala')->nullable();
            $table->text('rencana_tindak_lanjut')->nullable();
            $table->foreignUuid('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['indikator_id', 'tahun', 'bulan'], 'spm_capaian_unique');
            $table->index(['tahun', 'bulan', 'indikator_id'], 'spm_capaian_tahun_bulan_indikator_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE spm_capaian_bulanan ADD CONSTRAINT spm_capaian_tahun_check CHECK (tahun BETWEEN 2020 AND 2100)');
            DB::statement('ALTER TABLE spm_capaian_bulanan ADD CONSTRAINT spm_capaian_bulan_check CHECK (bulan BETWEEN 1 AND 12)');
            DB::statement('ALTER TABLE spm_capaian_bulanan ADD CONSTRAINT spm_capaian_dilayani_check CHECK (jumlah_dilayani >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_capaian_bulanan');
    }
};
