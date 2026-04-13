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
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
        });

        $existingUsernames = [];

        DB::table('users')
            ->select('id', 'name', 'email')
            ->orderBy('id')
            ->get()
            ->each(function (object $user) use (&$existingUsernames): void {
                $username = $this->generateUniqueUsername(
                    name: $user->name,
                    email: $user->email,
                    userId: $user->id,
                    existingUsernames: $existingUsernames,
                );

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['username' => $username]);

                $existingUsernames[] = $username;
            });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_username_unique');
            $table->dropColumn('username');
        });
    }

    /**
     * @param  array<int, string>  $existingUsernames
     */
    private function generateUniqueUsername(string $name, string $email, int $userId, array $existingUsernames): string
    {
        $baseUsername = $this->normalizeUsername($name);

        if (blank($baseUsername)) {
            $baseUsername = $this->normalizeUsername(Str::before($email, '@'));
        }

        if (blank($baseUsername)) {
            $baseUsername = "user{$userId}";
        }

        $username = $baseUsername;
        $suffix = 1;

        while (in_array($username, $existingUsernames, true)) {
            $username = "{$baseUsername}{$suffix}";
            $suffix++;
        }

        return $username;
    }

    private function normalizeUsername(string $value): string
    {
        return (string) Str::of($value)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9._-]+/', '')
            ->trim('.');
    }
};
