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
        Schema::create('absensi_pengajuan', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignUuid('pegawai_id')
                ->nullable()
                ->constrained('master_pegawai')
                ->nullOnDelete();

            $table->string('jenis', 30)->index();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->time('jam_koreksi')->nullable();
            $table->text('alasan');
            $table->string('lampiran_path', 255)->nullable();
            $table->string('status', 20)->default('Menunggu')->index();

            $table->foreignUuid('diproses_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('diproses_pada')->nullable();
            $table->text('catatan_penyetuju')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_pengajuan');
    }
};
