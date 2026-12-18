<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\SuperadminDeleteOtpMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * One-time email codes used when deleting a superadmin (fallback or alternative to TOTP).
 */
class SuperadminDeleteOtp
{
    public const TTL_SECONDS = 600;

    public const RESEND_SECONDS = 60;

    public static function cacheKey(User $actor): string
    {
        return 'superadmin_delete_otp:'.$actor->id;
    }

    public static function throttleKey(User $actor): string
    {
        return 'superadmin_delete_otp_sent:'.$actor->id;
    }

    public static function send(User $actor): void
    {
        if (Cache::has(self::throttleKey($actor))) {
            throw ValidationException::withMessages([
                'otp' => 'Wait a minute before requesting another email code.',
            ]);
        }

        $code = (string) random_int(100000, 999999);

        Cache::put(self::cacheKey($actor), [
            'hash' => Hash::make($code),
            'created_at' => now()->timestamp,
        ], self::TTL_SECONDS);

        Cache::put(self::throttleKey($actor), true, self::RESEND_SECONDS);

        $actor->notify(new SuperadminDeleteOtpMail($code));
    }

    public static function verify(User $actor, string $code): bool
    {
        $payload = Cache::get(self::cacheKey($actor));
        if (! is_array($payload) || empty($payload['hash'])) {
            return false;
        }

        $code = preg_replace('/\s+/', '', $code) ?? '';
        if ($code === '' || ! Hash::check($code, $payload['hash'])) {
            return false;
        }

        Cache::forget(self::cacheKey($actor));
        Cache::forget(self::throttleKey($actor));

        return true;
    }

    public static function forget(User $actor): void
    {
        Cache::forget(self::cacheKey($actor));
        Cache::forget(self::throttleKey($actor));
    }
}
