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
            $table->foreignUuid('unit_id')->nullable()->constrained('master_unit')->nullOnDelete();
            $table->string('kode', 20)->unique();
            $table->string('nama_indikator', 200);
            $table->string('satuan_sasaran', 100);
            $table->text('definisi_operasional')->nullable();
            $table->smallInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'urutan'], 'spm_indikator_active_urutan_idx');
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
