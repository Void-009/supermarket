<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$items = \App\Models\Item::where('name', 'like', '%nemotrol%')
    ->orWhere('name', 'like', '%nematrol%')
    ->orWhere('name', 'like', '%nemot%')
    ->get();

foreach ($items as $i) {
    echo $i->id . ' | pos=' . $i->pos_item_id . ' | ' . $i->name
        . ' | parent_id=' . ($i->parent_id ?? 'null')
        . ' | variation=' . ($i->is_variation ? 'Y' : 'N')
        . ' | qty=' . $i->quantity
        . ' | uq=' . $i->unit_quantity
        . ' | ov=' . ($i->unit_quantity_override ?? 'null')
        . ' | price=' . $i->price
        . ' | cost=' . ($i->cost_price ?? 'null')
        . ' | unit=' . ($i->unit ?? 'null')
        . PHP_EOL;
}

echo 'Total: ' . $items->count() . PHP_EOL;
