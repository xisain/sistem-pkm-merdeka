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
        Schema::create('absensi_hari_libur', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->date('tanggal')->unique();
            $table->string('nama', 150);
            $table->string('kategori', 30)->default('libur_nasional');
            $table->string('sumber', 30)->default('manual');
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_hari_libur');
    }
};
