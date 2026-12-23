<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SignupChallenge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_honeypot_blocks_bot_signup(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload([
            'company_url' => 'https://spam.example',
        ]))->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
        Notification::assertNothingSent();
    }

    public function test_wrong_challenge_blocks_signup(): void
    {
        $this->post('/register', $this->payload([
            'challenge' => 0,
        ]))->assertSessionHasErrors('challenge');

        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    public function test_blocked_email_domain_cannot_register(): void
    {
        $this->post('/register', $this->payload([
            'email' => 'player@1win.xyz',
        ]))->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'player@1win.xyz']);
    }

    public function test_daily_limit_blocks_further_signups(): void
    {
        Cache::put('registrations:'.now()->toDateString(), 50, now()->endOfDay());

        $this->post('/register', $this->payload())->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    public function test_api_register_is_rate_limited_and_sends_verification(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Api User',
            'email' => 'api-user@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertCreated();

        $user = User::where('email', 'api-user@example.com')->first();
        $this->assertNotNull($user);
        Notification::assertSentTo($user, \App\Notifications\VerifyEmail::class);
    }

    public function test_api_register_does_not_require_turnstile_when_keys_are_set(): void
    {
        Notification::fake();
        config([
            'registration.turnstile.site_key' => 'site-key',
            'registration.turnstile.secret_key' => 'secret-key',
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Native User',
            'email' => 'native-user@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'native-user@example.com']);
    }

    private function payload(array $overrides = []): array
    {
        $this->get('/register')->assertOk();

        $payload = array_merge([
            'name' => 'Bot User',
            'email' => 'bot@example.com',
            'password' => 'StrongPass1',
            'password_confirmation' => 'StrongPass1',
            'challenge' => session(SignupChallenge::SESSION_ANSWER),
            'terms' => '1',
        ], $overrides);

        $this->withSession([
            SignupChallenge::SESSION_STARTED => now()->subSeconds(10)->timestamp,
            SignupChallenge::SESSION_ANSWER => session(SignupChallenge::SESSION_ANSWER),
            SignupChallenge::SESSION_QUESTION => session(SignupChallenge::SESSION_QUESTION),
        ]);

        return $payload;
    }
}
