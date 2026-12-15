<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcement_banners', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->default(8)->change();
        });
    }

    public function down(): void
    {
        Schema::table('announcement_banners', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_seconds')->default(8)->change();
        });
    }
};
