<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * unit_quantity: how many base units make one sellable pack, straight from
     * the till's "Quantity Unit Quantity" export column (1 = single piece).
     *
     * unit_quantity_override: a manual correction that the POS sync never
     * writes. It exists for the rows where the till reports the wrong pack
     * size (or a child that is actually smaller than the parent's stock unit).
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->unsignedInteger('unit_quantity')->default(1)->after('quantity');
            $table->unsignedInteger('unit_quantity_override')->nullable()->after('unit_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['unit_quantity', 'unit_quantity_override']);
        });
    }
};
