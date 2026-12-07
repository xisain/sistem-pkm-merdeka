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
        Schema::table('spm_indikator', function (Blueprint $table): void {
            $table->foreignUuid('pj_user_id')
                ->nullable()
                ->after('unit_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->index('pj_user_id', 'spm_indikator_pj_user_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spm_indikator', function (Blueprint $table): void {
            $table->dropIndex('spm_indikator_pj_user_id_idx');
            $table->dropConstrainedForeignId('pj_user_id');
        });
    }
};
