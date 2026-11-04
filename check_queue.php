<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$jobs = \Illuminate\Support\Facades\DB::table('jobs')->where('queue', 'pos-sync')->get();
foreach ($jobs as $j) {
    echo "Job: {$j->id} attempts={$j->attempts} reserved={$j->reserved_at}\n";
}

$batches = \App\Models\PosSyncBatch::orderBy('id', 'desc')->take(5)->get();
foreach ($batches as $b) {
    echo "Batch: {$b->sync_id} status={$b->status} total={$b->total_items} processed={$b->processed_items} failed={$b->failed_items}\n";
}