<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_staff_account_keeps_only_the_permissions_that_were_ticked(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'superadmin',
            'is_active' => true,
        ]));

        $this->post(route('admin.users.store'), [
            'name' => 'Revenue Only',
            'email' => 'revenue@example.com',
            'password' => 'StrongPass1',
            'role' => 'agent',
            'is_active' => '1',
            'permissions' => [
                'view_revenue' => '1',
                'share_whatsapp' => '0',
            ],
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'revenue@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasPermission('view_revenue'));
        $this->assertFalse($user->hasPermission('process_orders'));
        $this->assertFalse($user->hasPermission('manage_chat'));
        $this->assertFalse($user->hasPermission('manage_complaints'));
        $this->assertFalse($user->hasPermission('share_whatsapp'));
        $this->assertFalse($user->hasPermission('modify_items'));
    }

    public function test_string_zero_is_not_treated_as_permission_granted(): void
    {
        $user = User::factory()->create([
            'role' => 'agent',
            'permissions' => ['share_whatsapp' => '0', 'view_revenue' => '1'],
        ]);

        $this->assertFalse($user->hasPermission('share_whatsapp'));
        $this->assertTrue($user->hasPermission('view_revenue'));
    }
}
