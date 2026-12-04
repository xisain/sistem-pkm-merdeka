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
        Schema::create('spm_target_tahunan', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('indikator_id')->constrained('spm_indikator')->cascadeOnDelete();
            $table->smallInteger('tahun');
            $table->integer('jumlah_sasaran')->default(0);
            $table->text('catatan')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['indikator_id', 'tahun'], 'spm_target_unique');
            $table->index(['tahun', 'indikator_id'], 'spm_target_tahun_indikator_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE spm_target_tahunan ADD CONSTRAINT spm_target_tahun_check CHECK (tahun BETWEEN 2020 AND 2100)');
            DB::statement('ALTER TABLE spm_target_tahunan ADD CONSTRAINT spm_target_sasaran_check CHECK (jumlah_sasaran >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_target_tahunan');
    }
};
