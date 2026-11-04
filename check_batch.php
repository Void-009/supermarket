<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$resp = \Illuminate\Support\Facades\Http::withHeaders([
    'Authorization' => 'Bearer 14|jjFwKr1Wrbnaier8THhpJ3CKl8uhFUUvC9olJ8B098e27f6d'
])->get('http://127.0.0.1:8000/api/pos/sync/batch/6fe0fba6-23e1-4211-b469-21bc3b3f0f07');

echo "Status: " . $resp->status() . "\n";
echo "Body: " . $resp->body() . "\n";