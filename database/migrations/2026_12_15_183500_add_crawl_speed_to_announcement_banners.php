<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcement_banners', function (Blueprint $table) {
            $table->string('crawl_speed', 20)->default('medium')->after('duration_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('announcement_banners', function (Blueprint $table) {
            $table->dropColumn('crawl_speed');
        });
    }
};
