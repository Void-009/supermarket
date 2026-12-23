<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'guest_token')) {
                $table->string('guest_token', 64)->nullable()->after('user_id');
                $table->index('guest_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'guest_token')) {
                $table->dropIndex(['guest_token']);
                $table->dropColumn('guest_token');
            }
        });
    }
};
