<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== name like %ultra% ===\n";
foreach (\App\Models\Item::where('name', 'like', '%ultra%')->limit(50)->get() as $i) {
    echo $i->id . ' | pos=' . $i->pos_item_id . ' | ' . $i->name
        . ' | parent_id=' . ($i->parent_id ?? 'null')
        . ' | qty=' . $i->quantity
        . ' | uq=' . $i->unit_quantity
        . ' | price=' . $i->price . PHP_EOL;
}

echo "=== name like %nemo% or %nema% ===\n";
foreach (\App\Models\Item::where('name', 'like', '%nemo%')->orWhere('name', 'like', '%nema%')->limit(50)->get() as $i) {
    echo $i->id . ' | pos=' . $i->pos_item_id . ' | ' . $i->name
        . ' | parent_id=' . ($i->parent_id ?? 'null')
        . ' | qty=' . $i->quantity
        . ' | uq=' . $i->unit_quantity
        . ' | price=' . $i->price . PHP_EOL;
}

echo "=== columns on items ===\n";
foreach (\Illuminate\Support\Facades\Schema::getColumnListing('items') as $c) {
    echo $c . PHP_EOL;
}
