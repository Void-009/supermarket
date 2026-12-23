<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationGuard
{
    public static function turnstileEnabled(): bool
    {
        return filled(config('registration.turnstile.site_key'))
            && filled(config('registration.turnstile.secret_key'));
    }

    public static function assertCanRegister(Request $request, bool $web = true): void
    {
        $ipKey = self::ipKey($request);
        $maxPerHour = max(1, (int) config('registration.per_ip_per_hour', 3));

        if (RateLimiter::tooManyAttempts($ipKey, $maxPerHour)) {
            throw ValidationException::withMessages([
                'email' => 'Too many signup attempts. Please wait and try again later.',
            ]);
        }

        RateLimiter::hit($ipKey, 3600);

        if (self::honeypotTripped($request)) {
            throw ValidationException::withMessages([
                'email' => 'Unable to create this account. Please try again.',
            ]);
        }

        if (self::dailyLimitReached()) {
            throw ValidationException::withMessages([
                'email' => 'New account signup is paused for today. Please try again tomorrow.',
            ]);
        }

        // Browser signup keeps Turnstile / the math challenge. The native
        // customer app cannot complete that widget, so API registration relies
        // on throttle, honeypot, daily cap, and email checks instead.
        if ($web) {
            self::assertWebHuman($request);
        }

        $email = Str::lower((string) $request->input('email'));

        if ($email !== '' && self::blockedEmail($email)) {
            throw ValidationException::withMessages([
                'email' => 'Please use a valid email address.',
            ]);
        }
    }

    public static function recordSuccessfulRegistration(): void
    {
        $key = self::dailyKey();
        Cache::add($key, 0, now()->endOfDay());
        Cache::increment($key);
    }

    public static function dailyLimitReached(): bool
    {
        $limit = max(1, (int) config('registration.daily_limit', 50));

        return (int) Cache::get(self::dailyKey(), 0) >= $limit;
    }

    public static function blockedEmail(string $email): bool
    {
        $domain = Str::lower((string) Str::after($email, '@'));
        $blocked = array_map('strtolower', config('registration.blocked_email_domains', []));

        return $domain !== '' && in_array($domain, $blocked, true);
    }

    private static function assertWebHuman(Request $request): void
    {
        if (SignupChallenge::startedTooSoon()) {
            throw ValidationException::withMessages([
                'challenge' => 'Please wait a moment and try again.',
            ]);
        }

        if (self::turnstileEnabled()) {
            self::assertTurnstile($request);

            return;
        }

        if (! SignupChallenge::matches($request->input('challenge'))) {
            SignupChallenge::issue();

            throw ValidationException::withMessages([
                'challenge' => 'Please solve the check to prove you are a person.',
            ]);
        }
    }

    private static function assertTurnstile(Request $request): void
    {
        $token = (string) $request->input('cf-turnstile-response', '');

        if ($token === '') {
            throw ValidationException::withMessages([
                'challenge' => 'Please complete the security check.',
            ]);
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('registration.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'challenge' => 'Security check failed. Please try again.',
            ]);
        }

        if (! $response->ok() || ! $response->json('success')) {
            throw ValidationException::withMessages([
                'challenge' => 'Security check failed. Please try again.',
            ]);
        }
    }

    private static function honeypotTripped(Request $request): bool
    {
        $field = (string) config('registration.honeypot_field', 'company_url');

        return filled($request->input($field));
    }

    private static function dailyKey(): string
    {
        return 'registrations:'.now()->toDateString();
    }

    private static function ipKey(Request $request): string
    {
        return 'register-ip:'.$request->ip();
    }
}
