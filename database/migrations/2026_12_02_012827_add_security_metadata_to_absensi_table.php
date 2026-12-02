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
            $table->string('foto_masuk_path', 255)->nullable();
            $table->string('foto_keluar_path', 255)->nullable();
            $table->string('ip_masuk', 45)->nullable();
            $table->string('ip_keluar', 45)->nullable();
            $table->string('user_agent_masuk', 255)->nullable();
            $table->string('user_agent_keluar', 255)->nullable();
            $table->string('device_hash_masuk', 64)->nullable()->index();
            $table->string('device_hash_keluar', 64)->nullable()->index();
            $table->boolean('is_anomali')->default(false)->index();
            $table->text('catatan_anomali')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table): void {
            $table->dropIndex(['device_hash_masuk']);
            $table->dropIndex(['device_hash_keluar']);
            $table->dropIndex(['is_anomali']);

            $table->dropColumn([
                'foto_masuk_path',
                'foto_keluar_path',
                'ip_masuk',
                'ip_keluar',
                'user_agent_masuk',
                'user_agent_keluar',
                'device_hash_masuk',
                'device_hash_keluar',
                'is_anomali',
                'catatan_anomali',
            ]);
        });
    }
};
