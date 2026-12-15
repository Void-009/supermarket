<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        User::whereIn('role', ['admin', 'agent'])->each(function (User $user) {
            $permissions = $user->permissions ?? [];
            if (array_key_exists('share_whatsapp', $permissions)) {
                return;
            }

            $permissions['share_whatsapp'] = true;
            $user->permissions = $permissions;
            $user->save();
        });
    }

    public function down(): void
    {
        User::whereIn('role', ['admin', 'agent'])->each(function (User $user) {
            $permissions = $user->permissions ?? [];
            unset($permissions['share_whatsapp']);
            $user->permissions = $permissions;
            $user->save();
        });
    }
};
