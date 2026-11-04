<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$items = \App\Models\Item::where('pos_item_id', 'like', '9000%')->get();
foreach ($items as $i) {
    echo "{$i->pos_item_id}: qty={$i->quantity}, uq={$i->unit_quantity}, override=" . ($i->unit_quantity_override ?? 'null') . ", packSize={$i->packSize()}, effective={$i->effectiveQuantity()}\n";
}