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
        Schema::create('master_pegawai', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Relasi
            $table->foreignUuid('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('jabatan_id')
                ->nullable()
                ->constrained('master_jabatan')
                ->nullOnDelete();

            $table->foreignUuid('unit_id')
                ->nullable()
                ->constrained('master_unit')
                ->nullOnDelete();

            // Identitas Pegawai
            $table->string('nama');
            $table->boolean('jenis_kelamin')->nullable();
            $table->string('nip')->nullable()->unique();
            $table->string('nik', 16)->nullable()->unique();

            $table->string('tempat')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('status_perkawinan')->nullable();
            $table->string('agama')->nullable();

            // Kepegawaian
            $table->string('status_kepegawaian')->nullable();
            $table->string('golongan_ruang')->nullable();
            $table->date('tmt_golongan')->nullable();

            $table->unsignedSmallInteger('masa_kerja_tahun')->nullable();
            $table->unsignedTinyInteger('masa_kerja_bulan')->nullable();

            // Pendidikan
            $table->string('pendidikan')->nullable();
            $table->string('nama_sekolah')->nullable();
            $table->unsignedSmallInteger('tahun_lulus')->nullable();
            $table->string('nomor_ijazah')->nullable();

            // STR
            $table->boolean('wajib_str')->default(false);
            $table->string('str_nomor')->nullable();
            $table->boolean('str_seumur_hidup')->default(false);
            $table->date('str_periode')->nullable();
            $table->date('str_kadaluarsa')->nullable();

            // SIP
            $table->string('sip_nomor')->nullable();
            $table->date('sip_periode')->nullable();
            $table->date('sip_kadaluarsa')->nullable();

            // Kontak
            $table->string('email')->nullable()->unique();
            $table->string('nomor_hp', 20)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_pegawai');
    }
};
