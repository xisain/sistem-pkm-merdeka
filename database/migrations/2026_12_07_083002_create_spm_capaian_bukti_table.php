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
        Schema::create('spm_capaian_bukti', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('capaian_id')
                ->constrained('spm_capaian_bulanan')
                ->cascadeOnDelete();
            $table->string('file_path');
            $table->string('nama_file_asli');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('ukuran_byte');
            $table->string('keterangan', 255)->nullable();
            $table->foreignUuid('diunggah_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('capaian_id', 'spm_capaian_bukti_capaian_id_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE spm_capaian_bukti ADD CONSTRAINT spm_capaian_bukti_ukuran_non_negative CHECK (ukuran_byte >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_capaian_bukti');
    }
};
