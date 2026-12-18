<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SuperadminDeleteOtpMail;
use App\Support\SuperadminDeleteOtp;
use App\Support\TotpAuthenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SuperadminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeSuperadmin(?string $email = null, string $password = 'Password123'): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => $email ?? ('super-'.uniqid().'@test.com'),
            'password' => bcrypt($password),
            'role' => 'superadmin',
            'is_active' => true,
            'permissions' => (new User(['role' => 'superadmin']))->getDefaultPermissions(),
        ]);
    }

    private function issueEmailOtp(User $actor): string
    {
        Notification::fake();
        SuperadminDeleteOtp::forget($actor);
        SuperadminDeleteOtp::send($actor);

        $code = null;
        Notification::assertSentTo($actor, SuperadminDeleteOtpMail::class, function (SuperadminDeleteOtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $this->assertNotEmpty($code);

        return $code;
    }

    private function enableTotp(User $actor): string
    {
        $totp = new TotpAuthenticator;
        $secret = $totp->generateSecret();
        $actor->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $secret;
    }

    public function test_superadmin_edit_requires_password_step(): void
    {
        $actor = $this->makeSuperadmin();
        $target = $this->makeSuperadmin();

        $this->actingAs($actor)
            ->from(route('admin.users.edit', $target))
            ->put(route('admin.users.update', $target), [
                'name' => 'Renamed Super',
                'email' => $target->email,
                'role' => 'superadmin',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.edit', $target))
            ->assertSessionHasErrors('current_password');

        $this->assertSame('Super Admin', $target->fresh()->name);

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), [
                'name' => 'Renamed Super',
                'email' => $target->email,
                'role' => 'superadmin',
                'is_active' => '1',
                'current_password' => 'Password123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Renamed Super', $target->fresh()->name);
    }

    public function test_superadmin_delete_requires_password_email_and_otp(): void
    {
        $actor = $this->makeSuperadmin();
        $target = $this->makeSuperadmin('other-super@test.com');

        $this->actingAs($actor)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $target), [
                'current_password' => 'Password123',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('superadmin_confirm');

        $this->actingAs($actor)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $target), [
                'current_password' => 'Password123',
                'superadmin_confirm' => 'other-super@test.com',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('otp');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'deleted_at' => null]);

        $otp = $this->issueEmailOtp($actor);

        $this->actingAs($actor)
            ->delete(route('admin.users.destroy', $target), [
                'current_password' => 'Password123',
                'superadmin_confirm' => 'other-super@test.com',
                'otp' => $otp,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_superadmin_delete_accepts_totp_code(): void
    {
        $actor = $this->makeSuperadmin();
        $target = $this->makeSuperadmin('totp-target@test.com');
        $secret = $this->enableTotp($actor);
        $otp = (new TotpAuthenticator)->currentOtp($secret);

        $this->actingAs($actor)
            ->delete(route('admin.users.destroy', $target), [
                'current_password' => 'Password123',
                'superadmin_confirm' => 'totp-target@test.com',
                'otp' => $otp,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_superadmin_can_enable_authenticator(): void
    {
        $actor = $this->makeSuperadmin();
        $totp = new TotpAuthenticator;

        $this->actingAs($actor)
            ->post(route('admin.two-factor.start'), ['current_password' => 'Password123'])
            ->assertRedirect(route('admin.two-factor.show'));

        $secret = session('two_factor_setup_secret');
        $this->assertNotEmpty($secret);

        $this->actingAs($actor)
            ->post(route('admin.two-factor.confirm'), [
                'otp' => $totp->currentOtp($secret),
            ])
            ->assertRedirect(route('admin.two-factor.show'));

        $this->assertTrue($actor->fresh()->hasTwoFactorEnabled());
    }

    public function test_last_active_superadmin_cannot_be_deleted(): void
    {
        $actor = $this->makeSuperadmin('boss@test.com');
        $victim = $this->makeSuperadmin('victim@test.com');
        $actor->update(['is_active' => false]);

        $this->assertTrue($victim->fresh()->isLastActiveSuperadmin());

        // Inactive accounts are logged out by middleware; exercise the last-active
        // guard the same way API / edge paths would without that middleware.
        $this->withoutMiddleware(\App\Http\Middleware\EnsureUserIsActive::class);

        $this->actingAs($actor)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $victim), [
                'current_password' => 'Password123',
                'superadmin_confirm' => 'victim@test.com',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('users', ['id' => $victim->id, 'deleted_at' => null]);
    }

    public function test_last_active_superadmin_cannot_be_deactivated(): void
    {
        $actor = $this->makeSuperadmin('boss2@test.com');
        $victim = $this->makeSuperadmin('victim2@test.com');
        $actor->update(['is_active' => false]);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureUserIsActive::class);

        $this->actingAs($actor)
            ->from(route('admin.users.edit', $victim))
            ->put(route('admin.users.update', $victim), [
                'name' => $victim->name,
                'email' => $victim->email,
                'role' => 'superadmin',
                'is_active' => '0',
                'current_password' => 'Password123',
                'superadmin_confirm' => 'victim2@test.com',
            ])
            ->assertRedirect(route('admin.users.edit', $victim))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue((bool) $victim->fresh()->is_active);
    }

    public function test_last_active_superadmin_cannot_be_demoted(): void
    {
        $only = $this->makeSuperadmin('only@test.com');

        $this->actingAs($only)
            ->from(route('admin.users.edit', $only))
            ->put(route('admin.users.update', $only), [
                'name' => $only->name,
                'email' => $only->email,
                'role' => 'admin',
                'is_active' => '1',
                'current_password' => 'Password123',
                'superadmin_confirm' => 'only@test.com',
            ])
            ->assertRedirect(route('admin.users.edit', $only))
            ->assertSessionHasErrors('current_password');

        $this->assertSame('superadmin', $only->fresh()->role);
    }

    public function test_wrong_password_blocks_superadmin_change(): void
    {
        $actor = $this->makeSuperadmin();
        $target = $this->makeSuperadmin();

        $this->actingAs($actor)
            ->from(route('admin.users.edit', $target))
            ->put(route('admin.users.update', $target), [
                'name' => 'Hacked',
                'email' => $target->email,
                'role' => 'superadmin',
                'is_active' => '1',
                'current_password' => 'WrongPass1',
            ])
            ->assertRedirect(route('admin.users.edit', $target))
            ->assertSessionHasErrors('current_password');

        $this->assertSame('Super Admin', $target->fresh()->name);
    }

    public function test_non_superadmin_still_cannot_edit_a_superadmin(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'admin',
            'is_active' => true,
            'permissions' => array_merge(
                (new User(['role' => 'admin']))->getDefaultPermissions(),
                ['manage_users' => true]
            ),
        ]);
        $target = $this->makeSuperadmin();

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $target))
            ->assertRedirect(route('admin.users.index'));

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $target), [
                'current_password' => 'Password123',
                'superadmin_confirm' => $target->email,
                'otp' => '123456',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $target->id, 'deleted_at' => null]);
    }

    public function test_superadmin_cannot_delete_themselves(): void
    {
        $actor = $this->makeSuperadmin();

        $this->actingAs($actor)
            ->delete(route('admin.users.destroy', $actor), [
                'current_password' => 'Password123',
                'superadmin_confirm' => $actor->email,
                'otp' => '123456',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $actor->id, 'deleted_at' => null]);
    }
}
