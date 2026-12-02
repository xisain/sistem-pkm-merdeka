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
        Schema::create('absensi_audit_log', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('pegawai_id')
                ->nullable()
                ->constrained('master_pegawai')
                ->nullOnDelete();

            $table->foreignUuid('absensi_id')
                ->nullable()
                ->constrained('absensi')
                ->nullOnDelete();

            $table->foreignUuid('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('tipe_event', 50)->index();
            $table->string('tingkat', 20)->index();
            $table->text('deskripsi');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('device_hash', 64)->nullable()->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('akurasi_gps', 8, 2)->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('sudah_ditinjau')->default(false)->index();

            $table->foreignUuid('ditinjau_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('ditinjau_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_audit_log');
    }
};
