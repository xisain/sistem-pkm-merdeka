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
        Schema::create('shift_schedules', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('pegawai_id')
                ->constrained('master_pegawai')
                ->cascadeOnDelete();

            $table->foreignUuid('shift_id')
                ->constrained('shifts')
                ->restrictOnDelete();

            $table->date('shift_date');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['pegawai_id', 'shift_date']);
            $table->index(['shift_date', 'shift_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shift_schedules');
    }
};
