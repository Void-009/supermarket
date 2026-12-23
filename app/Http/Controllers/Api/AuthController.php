<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\User;
use App\Support\GuestCart;
use App\Support\RegistrationGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        try {
            RegistrationGuard::assertCanRegister($request, web: false);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Unable to create this account.',
                'errors' => $e->errors(),
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $validated['email'] = Str::lower($validated['email']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'role' => 'customer',
            'is_active' => true,
        ]);

        RegistrationGuard::recordSuccessfulRegistration($request);
        $mailSent = $user->deliverEmailVerificationNotification();

        GuestCart::mergeIntoUser($request, $user);
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => $mailSent
                ? 'Account created successfully. Please verify your email before signing in.'
                : 'Account created, but the verification email could not be sent. Use Resend verification, then check spam.',
            'mail_sent' => $mailSent,
            'user' => $this->userPayload($user),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', Str::lower($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact support.',
            ], 403);
        }

        if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Please verify your email address before continuing.',
                'requires_email_verification' => true,
                'email' => $user->email,
            ], 403);
        }

        GuestCart::mergeIntoUser($request, $user);
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'user' => $this->userPayload($user),
            'token' => $token,
        ]);
    }

    /**
     * Native admin/agent login. Website admin login stays on the Turnstile-
     * protected session form; this path only issues a Sanctum token to staff.
     */
    public function adminLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', Str::lower($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ], 401);
        }

        if (! $user->isAdminOrAgent()) {
            return response()->json([
                'success' => false,
                'message' => 'This app is for staff accounts only.',
            ], 403);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact support.',
            ], 403);
        }

        if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Please verify your email address before continuing.',
                'requires_email_verification' => true,
                'email' => $user->email,
            ], 403);
        }

        $token = $user->createToken('admin-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'user' => $this->userPayload($user),
            'token' => $token,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'current_password' => 'nullable|required_with:new_password|string',
            'new_password' => ['nullable', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        if ($request->filled('current_password')) {
            if (! Hash::check($validated['current_password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect.',
                ], 422);
            }

            $user->password = Hash::make($validated['new_password']);
        }

        if ($request->hasFile('profile_image')) {
            $this->storeProfileImage($user, $request->file('profile_image'));
        }

        $user->fill([
            'name' => $validated['name'] ?? $user->name,
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $user->phone,
            'address' => array_key_exists('address', $validated) ? $validated['address'] : $user->address,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user' => $this->userPayload($user->fresh()),
        ]);
    }

    public function updateProfileImage(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'profile_image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $this->storeProfileImage($user, $request->file('profile_image'));
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile photo updated.',
            'user' => $this->userPayload($user->fresh()),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    public function checkoutDetails(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'details' => [
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'address' => $user->address,
            ],
        ]);
    }

    public function saveCheckoutDetails(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $user->fill([
            'name' => $validated['name'] ?? $user->name,
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $user->phone,
            'address' => array_key_exists('address', $validated) ? $validated['address'] : $user->address,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Checkout details saved.',
            'user' => $this->userPayload($user->fresh()),
        ]);
    }

    private function storeProfileImage(User $user, \Illuminate\Http\UploadedFile $file): void
    {
        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $user->profile_image = $file->store('profile', 'public');
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Staff accounts cannot be deleted from the app.',
            ], 422);
        }

        $validated = $request->validate([
            'password' => 'required|string',
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password is incorrect.',
            ], 422);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->cartItems()->forceDelete();
            $user->favorites()->forceDelete();
            $user->pushSubscriptions()->forceDelete();
            Chat::where('customer_id', $user->id)->forceDelete();

            $user->forceFill([
                'name' => 'Deleted User',
                'email' => 'deleted_' . $user->id . '@deleted.invalid',
                'phone' => null,
                'address' => null,
                'profile_image' => null,
                'is_active' => false,
            ])->save();

            $user->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Your account has been deleted.',
        ]);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $email = Str::lower($validated['email']);
        $user = User::where('email', $email)->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            $key = 'verify-resend:'.$user->id;

            if (RateLimiter::tooManyAttempts($key, 3)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please wait before requesting another verification email.',
                ], 429);
            }

            RateLimiter::hit($key, 3600);

            if (! $user->deliverEmailVerificationNotification()) {
                return response()->json([
                    'success' => false,
                    'message' => 'We could not send the verification email. Please try again shortly.',
                    'mail_sent' => false,
                ], 503);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'If that account still needs verification, we sent another email. Check inbox and spam.',
            'mail_sent' => true,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        Password::sendResetLink(['email' => Str::lower($validated['email'])]);

        return response()->json([
            'success' => true,
            'message' => 'If that email is registered, a password reset link has been sent.',
        ]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
            'role' => $user->role,
            'is_active' => (bool) $user->is_active,
            'profile_image' => $user->profile_image
                ? asset('storage/' . $user->profile_image)
                : null,
            'permissions' => $user->permissions,
            'email_verified_at' => $user->email_verified_at?->toISOString(),
            'is_admin' => $user->isAdminOrAgent(),
            'created_at' => $user->created_at?->toISOString(),
        ];
    }
}
