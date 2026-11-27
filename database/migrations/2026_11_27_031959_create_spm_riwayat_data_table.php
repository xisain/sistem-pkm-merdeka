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
        Schema::create('spm_riwayat_data', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('data_bulanan_id')->constrained('spm_data_bulanan')->cascadeOnDelete();
            $table->string('aksi', 30);
            $table->json('nilai_sebelum')->nullable();
            $table->json('nilai_sesudah');
            $table->text('alasan_perubahan')->nullable();
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['data_bulanan_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_riwayat_data');
    }
};
