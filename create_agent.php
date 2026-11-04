<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

$u = User::firstOrCreate(
    ['email' => 'posagent@test.com'],
    ['name' => 'POS Agent', 'password' => Hash::make('testpass1'), 'role' => 'agent', 'is_active' => true]
);
$u->is_active = true;
$u->role = 'agent';
$u->save();

// Revoke existing tokens
$u->tokens()->delete();
$token = $u->createToken('pos-sync', ['pos:sync']);
echo $token->plainTextToken . "\n";
echo $u->id . "\n";
