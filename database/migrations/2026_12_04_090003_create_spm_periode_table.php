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
        Schema::create('spm_periode', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->smallInteger('tahun');
            $table->smallInteger('bulan');
            $table->string('status', 20)->default('terbuka');
            $table->foreignUuid('dikunci_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikunci_pada')->nullable();
            $table->text('catatan_kunci')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'bulan'], 'spm_periode_tahun_bulan_unique');
            $table->index(['tahun', 'status'], 'spm_periode_tahun_status_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE spm_periode ADD CONSTRAINT spm_periode_tahun_check CHECK (tahun BETWEEN 2020 AND 2100)');
            DB::statement('ALTER TABLE spm_periode ADD CONSTRAINT spm_periode_bulan_check CHECK (bulan BETWEEN 1 AND 12)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_periode');
    }
};
