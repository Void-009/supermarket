<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = \App\Models\User::firstOrCreate(
    ['email' => 'agent@local.test'],
    ['name' => 'POS Agent', 'role' => 'agent', 'is_active' => true, 'password' => bcrypt('testpass1')]
);
$user->markEmailAsVerified();

echo "User ID: {$user->id}\n";
echo "Token (password): testpass1\n";