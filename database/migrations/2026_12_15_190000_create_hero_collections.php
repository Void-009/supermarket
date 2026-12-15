<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hero_collections')) {
            Schema::create('hero_collections', function (Blueprint $table) {
                $table->id();
                $table->string('title')->nullable();
                $table->unsignedInteger('duration_seconds')->default(30);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->string('background_mode', 16)->default('theme');
                $table->string('theme', 24)->default('emerald');
                $table->string('background_color', 7)->nullable();
                $table->string('image_path')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('hero_collection_items', 'hero_collection_id')) {
            Schema::table('hero_collection_items', function (Blueprint $table) {
                $table->foreignId('hero_collection_id')->nullable()->after('id');
            });

            $hasItems = DB::table('hero_collection_items')->exists();
            $title = DB::table('settings')->where('key', 'hero_collection_title')->value('value');
            $enabled = DB::table('settings')->where('key', 'hero_collection_enabled')->value('value') === '1';

            if ($hasItems || filled($title) || $enabled) {
                $id = DB::table('hero_collections')->insertGetId([
                    'title' => filled($title) ? $title : 'Featured',
                    'duration_seconds' => 30,
                    'sort_order' => 1,
                    'is_active' => $enabled,
                    'background_mode' => 'theme',
                    'theme' => 'emerald',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('hero_collection_items')->whereNull('hero_collection_id')->update(['hero_collection_id' => $id]);
            }
        }

        $this->rewireItems();
    }

    private function rewireItems(): void
    {
        $indexes = collect(DB::select('show index from hero_collection_items'))->pluck('Key_name');
        $foreigns = collect(DB::select("
            select CONSTRAINT_NAME, COLUMN_NAME
            from information_schema.KEY_COLUMN_USAGE
            where TABLE_SCHEMA = database()
              and TABLE_NAME = 'hero_collection_items'
              and REFERENCED_TABLE_NAME is not null
        "));
        $column = collect(DB::select('show columns from hero_collection_items'))->firstWhere('Field', 'hero_collection_id');

        Schema::table('hero_collection_items', function (Blueprint $table) use ($indexes, $foreigns) {
            if ($foreigns->contains(fn ($fk) => $fk->COLUMN_NAME === 'item_id')) {
                $table->dropForeign(['item_id']);
            }
            if ($indexes->contains('hero_collection_items_item_id_unique')) {
                $table->dropUnique(['item_id']);
            }
        });

        $indexes = collect(DB::select('show index from hero_collection_items'))->pluck('Key_name');
        $foreigns = collect(DB::select("
            select COLUMN_NAME
            from information_schema.KEY_COLUMN_USAGE
            where TABLE_SCHEMA = database()
              and TABLE_NAME = 'hero_collection_items'
              and REFERENCED_TABLE_NAME is not null
        "))->pluck('COLUMN_NAME');

        Schema::table('hero_collection_items', function (Blueprint $table) use ($indexes, $foreigns, $column) {
            if (! $foreigns->contains('item_id')) {
                $table->foreign('item_id')->references('id')->on('items')->cascadeOnDelete();
            }
            if ($column && $column->Null === 'YES') {
                $table->unsignedBigInteger('hero_collection_id')->nullable(false)->change();
            }
            if (! $foreigns->contains('hero_collection_id')) {
                $table->foreign('hero_collection_id')->references('id')->on('hero_collections')->cascadeOnDelete();
            }
            if (! $indexes->contains('hero_collection_items_hero_collection_id_item_id_unique')) {
                $table->unique(['hero_collection_id', 'item_id']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('hero_collection_items', function (Blueprint $table) {
            $table->dropUnique(['hero_collection_id', 'item_id']);
            $table->dropForeign(['hero_collection_id']);
            $table->dropColumn('hero_collection_id');
            $table->unique('item_id');
        });

        Schema::dropIfExists('hero_collections');
    }
};
