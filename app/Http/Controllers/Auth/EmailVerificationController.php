<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        return view('auth.verify-email');
    }

    public function verify(Request $request)
    {
        $user = User::findOrFail($request->route('id'));

        if (! $request->user() || (int) $request->user()->id !== (int) $user->id) {
            abort(403);
        }

        if (! hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            abort(403);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));

            try {
                Mail::to($user)->send(new WelcomeMail($user));
            } catch (\Throwable $e) {
                Log::warning('Failed to send welcome email to '.$user->email.': '.$e->getMessage());
            }
        }

        return redirect()->route('home')->with('verified', true);
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $key = 'verify-resend:'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors([
                'email' => 'Please wait before requesting another verification email.',
            ]);
        }

        RateLimiter::hit($key, 3600);

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', __('messages.verification_sent'));
    }
}
