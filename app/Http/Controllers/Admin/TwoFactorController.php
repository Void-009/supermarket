<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SuperadminDeleteOtp;
use App\Support\TotpAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function show(Request $request, TotpAuthenticator $totp): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperadmin()) {
            return redirect()->route('admin.profile')
                ->with('error', 'Authenticator setup is only available for superadmins.');
        }

        $pendingSecret = $request->session()->get('two_factor_setup_secret');
        $qr = null;
        $manual = null;

        if (! $user->hasTwoFactorEnabled() && is_string($pendingSecret) && $pendingSecret !== '') {
            $qr = $totp->qrCodeDataUri($user, $pendingSecret);
            $manual = $pendingSecret;
        }

        return view('admin.two-factor', [
            'user' => $user,
            'enabled' => $user->hasTwoFactorEnabled(),
            'qrDataUri' => $qr,
            'manualSecret' => $manual,
        ]);
    }

    public function start(Request $request, TotpAuthenticator $totp): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperadmin(), 403);

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.show')
                ->with('error', 'Authenticator is already enabled.');
        }

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $secret = $totp->generateSecret();
        $request->session()->put('two_factor_setup_secret', $secret);

        return redirect()->route('admin.two-factor.show')
            ->with('success', 'Scan the QR code, then confirm with a code from your app.');
    }

    public function confirm(Request $request, TotpAuthenticator $totp): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperadmin(), 403);

        $secret = $request->session()->get('two_factor_setup_secret');
        if (! is_string($secret) || $secret === '') {
            return redirect()->route('admin.two-factor.show')
                ->with('error', 'Start authenticator setup again.');
        }

        $data = $request->validate([
            'otp' => ['required', 'string'],
        ]);

        $rateKey = 'two-factor-confirm:'.$user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return back()->withErrors(['otp' => 'Too many incorrect codes. Wait a few minutes and try again.']);
        }

        if (! $totp->verify($secret, $data['otp'])) {
            RateLimiter::hit($rateKey, 600);

            return back()->withErrors(['otp' => 'That authenticator code is invalid.'])->withInput();
        }

        RateLimiter::clear($rateKey);

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('two_factor_setup_secret');

        return redirect()->route('admin.two-factor.show')
            ->with('success', 'Authenticator app enabled. It will be required when deleting superadmins.');
    }

    public function disable(Request $request, TotpAuthenticator $totp): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperadmin(), 403);

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'otp' => ['required', 'string'],
        ]);

        $rateKey = 'two-factor-disable:'.$user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return back()->withErrors(['otp' => 'Too many incorrect codes. Wait a few minutes and try again.']);
        }

        if (! $user->hasTwoFactorEnabled() || ! $totp->verify((string) $user->two_factor_secret, $data['otp'])) {
            RateLimiter::hit($rateKey, 600);

            return back()->withErrors(['otp' => 'That authenticator code is invalid.'])->withInput();
        }

        RateLimiter::clear($rateKey);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->forget('two_factor_setup_secret');

        return redirect()->route('admin.two-factor.show')
            ->with('success', 'Authenticator app disabled. Email codes will be used for superadmin deletes.');
    }

    public function sendDeleteOtp(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperadmin(), 403);

        SuperadminDeleteOtp::send($user);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'A confirmation code was sent to '.$user->email.'.',
            ]);
        }

        return back()->with('success', 'A confirmation code was sent to '.$user->email.'.');
    }
}
