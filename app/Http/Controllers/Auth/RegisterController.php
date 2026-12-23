<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RegistrationGuard;
use App\Support\SignupChallenge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        $challenge = SignupChallenge::issue();

        return view('auth.register', [
            'challengeQuestion' => $challenge['question'],
            'turnstileSiteKey' => RegistrationGuard::turnstileEnabled()
                ? config('registration.turnstile.site_key')
                : null,
        ]);
    }

    public function register(Request $request)
    {
        RegistrationGuard::assertCanRegister($request, web: true);

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::defaults()],
            'phone' => 'nullable|string|max:50',
            'terms' => 'accepted',
        ];

        if (! RegistrationGuard::turnstileEnabled()) {
            $rules['challenge'] = 'required';
        }

        $validated = $request->validate($rules);

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role' => 'customer',
            'is_active' => true,
        ]);

        RegistrationGuard::recordSuccessfulRegistration($request);

        $user->sendEmailVerificationNotification();

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
