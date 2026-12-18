<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $needsSecret = ! Schema::hasColumn('users', 'two_factor_secret');
        $needsConfirmed = ! Schema::hasColumn('users', 'two_factor_confirmed_at');

        if (! $needsSecret && ! $needsConfirmed) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($needsSecret, $needsConfirmed) {
            if ($needsSecret) {
                $table->text('two_factor_secret')->nullable();
            }

            if ($needsConfirmed) {
                $table->timestamp('two_factor_confirmed_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Leave columns in place: some environments already had them from an
        // earlier local migration, and dropping would wipe authenticator setup.
    }
};
