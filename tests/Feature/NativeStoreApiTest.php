<?php

namespace Tests\Feature;

use App\Models\DevicePushToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NativeStoreApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_register_a_native_device_token(): void
    {
        $this->postJson('/api/v1/push/device', [
            'token' => str_repeat('a', 32),
            'platform' => 'android',
        ])->assertUnauthorized();
    }

    public function test_sanctum_user_can_register_and_remove_a_device_token(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $token = str_repeat('n', 40);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/push/device', [
            'token' => $token,
            'platform' => 'android',
        ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('device_push_tokens', [
            'user_id' => $user->id,
            'platform' => 'android',
            'token_hash' => DevicePushToken::hashToken($token),
        ]);

        $this->postJson('/api/v1/push/device/unsubscribe', ['token' => $token])
            ->assertOk();

        $this->assertDatabaseMissing('device_push_tokens', [
            'token_hash' => DevicePushToken::hashToken($token),
        ]);
    }

    public function test_v1_search_accepts_a_public_query(): void
    {
        $this->getJson('/api/v1/search?q=oil')
            ->assertOk()
            ->assertJsonStructure(['items', 'mode', 'total']);
    }
}
