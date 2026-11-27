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
        Schema::create('spm_data_bulanan', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('target_id')->constrained('spm_target')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedInteger('jumlah_terlayani')->default(0);
            $table->decimal('capaian_persentase', 6, 2)->default(0.00);
            $table->string('status', 20)->default('draft');
            $table->text('catatan')->nullable();
            $table->string('bukti_dukung_path')->nullable();
            $table->foreignUuid('input_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();

            $table->unique(['target_id', 'bulan']);
            $table->index(['bulan', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_data_bulanan');
    }
};
