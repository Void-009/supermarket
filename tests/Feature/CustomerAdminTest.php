<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_customers_and_purge_unverified_accounts(): void
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
            'is_active' => true,
            'permissions' => (new User(['role' => 'superadmin']))->getDefaultPermissions(),
        ]);

        $spam = User::factory()->unverified()->create([
            'role' => 'customer',
            'email' => 'spam@example.com',
        ]);
        $real = User::factory()->create([
            'role' => 'customer',
            'email' => 'real@example.com',
        ]);

        $this->actingAs($admin)
            ->get('/admin/customers?status=unverified')
            ->assertOk()
            ->assertSee('spam@example.com')
            ->assertDontSee('real@example.com');

        $this->actingAs($admin)
            ->post('/admin/customers/purge-unverified')
            ->assertRedirect(route('admin.customers.index', ['status' => 'unverified']));

        $this->assertDatabaseMissing('users', ['id' => $spam->id]);
        $this->assertDatabaseHas('users', ['id' => $real->id]);
    }
}
