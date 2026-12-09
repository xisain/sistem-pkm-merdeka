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
        Schema::create('spm_audit_log', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->index('actor_user_id');

            $table->foreignUuid('indikator_id')
                ->nullable()
                ->constrained('spm_indikator')
                ->nullOnDelete();
            $table->index('indikator_id');

            $table->string('tipe_event', 50)->index();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->unsignedTinyInteger('bulan')->nullable();
            $table->text('deskripsi');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tahun', 'bulan']);
            $table->index(['tipe_event', 'created_at']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_audit_log');
    }
};
