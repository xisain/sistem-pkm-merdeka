<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('email')->nullable()->change();
        });

        $usedUsernames = DB::table('users')
            ->whereNotNull('username')
            ->pluck('username')
            ->map(static fn (string $username): string => strtolower($username))
            ->flip()
            ->all();

        DB::table('users')
            ->whereNull('username')
            ->orderBy('created_at')
            ->get(['id', 'name', 'email'])
            ->each(function (object $user) use (&$usedUsernames): void {
                $rawBase = filled($user->email)
                    ? Str::before((string) $user->email, '@')
                    : Str::slug((string) $user->name, '.');

                $base = strtolower((string) preg_replace('/[^a-zA-Z0-9._-]+/', '', $rawBase));
                $base = trim($base, '.-');

                if ($base === '') {
                    $base = 'user';
                }

                $candidate = $base;
                $suffix = 2;

                while (isset($usedUsernames[$candidate])) {
                    $candidate = $base.$suffix;
                    $suffix++;
                }

                $usedUsernames[$candidate] = true;

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['username' => $candidate]);
            });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
