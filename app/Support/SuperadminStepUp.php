<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Second step before changing another superadmin: the acting superadmin must
 * prove they still know their password. Delete and deactivate also require
 * typing that account's email. Delete also requires a TOTP or email OTP, and
 * the last active superadmin cannot be removed.
 */
class SuperadminStepUp
{
    public static function activeCount(): int
    {
        return (int) User::where('role', 'superadmin')->where('is_active', true)->count();
    }

    public static function isLastActive(User $user): bool
    {
        return $user->isSuperadmin()
            && (bool) $user->is_active
            && self::activeCount() <= 1;
    }

    public static function requirePassword(Request $request): void
    {
        $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'Enter the login password for the account you are signed in with.',
        ]);

        $actor = $request->user();
        $fresh = $actor ? User::query()->find($actor->getAuthIdentifier()) : null;
        $plain = (string) $request->input('current_password');

        if (! $fresh || ! Hash::check($plain, $fresh->getAuthPassword())) {
            $email = $fresh?->email ?? 'your account';

            throw ValidationException::withMessages([
                'current_password' => 'That is not the login password for '.$email.'. Enter the password for the account you are signed in with.',
            ]);
        }
    }

    public static function requirePasswordAndTargetEmail(Request $request, User $target): void
    {
        self::requirePassword($request);

        $request->validate([
            'superadmin_confirm' => ['required', 'string'],
        ], [
            'superadmin_confirm.required' => 'Type the superadmin email to confirm this action.',
        ]);

        $typed = strtolower(trim((string) $request->input('superadmin_confirm')));
        if ($typed !== strtolower((string) $target->email)) {
            throw ValidationException::withMessages([
                'superadmin_confirm' => 'Type the exact email of that superadmin to confirm.',
            ]);
        }
    }

    public static function requirePasswordAndBulkPhrase(Request $request): void
    {
        self::requirePassword($request);

        $request->validate([
            'superadmin_confirm' => ['required', 'string'],
        ], [
            'superadmin_confirm.required' => 'Type MODIFY SUPERADMINS to confirm.',
        ]);

        if (strtoupper(trim((string) $request->input('superadmin_confirm'))) !== 'MODIFY SUPERADMINS') {
            throw ValidationException::withMessages([
                'superadmin_confirm' => 'Type MODIFY SUPERADMINS to confirm.',
            ]);
        }
    }

    /**
     * Delete of a superadmin also needs a fresh OTP from the actor's authenticator
     * app (if enabled) or a one-time code emailed to the actor.
     */
    public static function requireDeleteOtp(Request $request, User $actor): void
    {
        $request->validate([
            'otp' => ['required', 'string'],
        ], [
            'otp.required' => $actor->hasTwoFactorEnabled()
                ? 'Enter your authenticator code or an email code.'
                : 'Enter the email confirmation code (send one first).',
        ]);

        $otp = (string) $request->input('otp');
        $rateKey = 'superadmin-delete-otp:'.$actor->id;

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'otp' => 'Too many incorrect codes. Wait a few minutes and try again.',
            ]);
        }

        if ($actor->hasTwoFactorEnabled()) {
            $secret = $actor->two_factor_secret;
            if (is_string($secret) && $secret !== '' && (new TotpAuthenticator)->verify($secret, $otp)) {
                RateLimiter::clear($rateKey);

                return;
            }
        }

        if (SuperadminDeleteOtp::verify($actor, $otp)) {
            RateLimiter::clear($rateKey);

            return;
        }

        RateLimiter::hit($rateKey, 600);

        throw ValidationException::withMessages([
            'otp' => $actor->hasTwoFactorEnabled()
                ? 'That code is invalid. Use your authenticator app or a fresh email code.'
                : 'That email code is invalid or expired. Send a new one and try again.',
        ]);
    }

    public static function guardLastActive(User $user, string $action): void
    {
        if (! self::isLastActive($user)) {
            return;
        }

        $message = match ($action) {
            'delete' => 'You cannot delete the last active superadmin.',
            'deactivate' => 'You cannot deactivate the last active superadmin.',
            'demote' => 'You cannot demote the last active superadmin.',
            default => 'That would remove the last active superadmin.',
        };

        throw ValidationException::withMessages([
            'current_password' => $message,
        ]);
    }
}
