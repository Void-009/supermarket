<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = \App\Models\User::where('email', 'agent@local.test')->first();
if (!$user) {
    echo "User not found\n";
    exit(1);
}

$token = $user->createToken('pos-agent', ['pos:sync'])->plainTextToken;
echo "Token: $token\n";

// Also update the agent config.json
$configPath = 'C:\Users\Smk\Desktop\pos-sync-agent\config.json';
$config = json_decode(file_get_contents($configPath), true);
$config['api']['token'] = $token;
file_put_contents($configPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Updated agent config.json\n";