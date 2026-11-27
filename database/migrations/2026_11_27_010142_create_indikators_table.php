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
        Schema::create('spm_indikator', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('kode_indikator', 30)->unique();
            $table->string('nama_indikator');
            $table->text('definisi_operasional')->nullable();
            $table->string('satuan', 50)->default('Orang');
            $table->foreignUuid('unit_id')->nullable()->constrained('master_unit')->nullOnDelete();
            $table->foreignUuid('penanggung_jawab_id')->nullable()->constrained('master_pegawai')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_indikator');
    }
};
