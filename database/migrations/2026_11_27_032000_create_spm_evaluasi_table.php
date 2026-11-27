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
        Schema::create('spm_evaluasi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('target_id')->constrained('spm_target')->cascadeOnDelete();
            $table->foreignUuid('data_bulanan_id')->nullable()->constrained('spm_data_bulanan')->nullOnDelete();
            $table->string('periode_tipe', 20)->default('bulanan');
            $table->unsignedTinyInteger('periode_nilai')->nullable();
            $table->text('analisis_masalah');
            $table->text('akar_penyebab')->nullable();
            $table->text('rencana_tindak_lanjut');
            $table->foreignUuid('pic_pegawai_id')->nullable()->constrained('master_pegawai')->nullOnDelete();
            $table->date('tenggat_waktu')->nullable();
            $table->string('status_rtl', 20)->default('belum_mulai');
            $table->foreignUuid('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['target_id', 'periode_tipe', 'status_rtl']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_evaluasi');
    }
};
