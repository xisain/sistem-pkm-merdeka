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
        Schema::table('absensi', function (Blueprint $table): void {
            $table->foreignUuid('shift_id')
                ->nullable()
                ->after('pegawai_id')
                ->constrained('shifts')
                ->nullOnDelete();

            $table->date('shift_date')->nullable()->after('tanggal');
            $table->timestamp('checked_in_at')->nullable()->after('jam_masuk');
            $table->timestamp('checked_out_at')->nullable()->after('jam_keluar');

            $table->index(['user_id', 'shift_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'shift_date']);
            $table->dropConstrainedForeignId('shift_id');
            $table->dropColumn([
                'shift_date',
                'checked_in_at',
                'checked_out_at',
            ]);
        });
    }
};
