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
        Schema::create('surat_medis', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('jenis', 16)->index();
            $table->string('nomor_surat', 100)->unique();
            $table->unsignedInteger('nomor_urut');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->date('tanggal_surat')->index();

            // Data Pasien
            $table->string('nama_pasien', 150);
            $table->string('nik', 16)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->unsignedTinyInteger('umur')->nullable();
            $table->string('jenis_kelamin', 1); // L | P
            $table->string('pekerjaan', 120)->nullable();
            $table->text('alamat');

            // Data Pemeriksaan (Surat Sehat)
            $table->unsignedSmallInteger('tinggi_badan')->nullable();
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->string('tekanan_darah', 20)->nullable();
            $table->unsignedSmallInteger('nadi')->nullable();
            $table->decimal('suhu_tubuh', 4, 1)->nullable();
            $table->string('golongan_darah', 5)->nullable();
            $table->string('buta_warna', 30)->nullable();
            $table->string('keperluan', 255)->nullable();
            $table->string('hasil_pemeriksaan', 100)->nullable();

            // Data Istirahat (Surat Sakit)
            $table->unsignedTinyInteger('lama_istirahat_hari')->nullable();
            $table->date('tanggal_mulai_istirahat')->nullable();
            $table->date('tanggal_selesai_istirahat')->nullable();
            $table->string('diagnosis', 255)->nullable();
            $table->text('catatan')->nullable();

            // Data Dokter / Pemeriksa
            $table->foreignUuid('dokter_pegawai_id')
                ->nullable()
                ->constrained('master_pegawai')
                ->nullOnDelete();
            $table->string('nama_dokter', 150);
            $table->string('nip_dokter', 50)->nullable();
            $table->string('sip_dokter', 80)->nullable();
            $table->string('jabatan_dokter', 120)->nullable();

            // Audit Metadata
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['jenis', 'tahun', 'nomor_urut']);
            $table->index(['tanggal_surat', 'jenis']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_medis');
    }
};
