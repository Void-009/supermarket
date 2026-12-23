<?php

namespace App\Providers;

use App\Models\AnnouncementBanner;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\PaymentSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        Password::defaults(function () {
            return Password::min(8)->letters()->numbers();
        });

        RateLimiter::for('pos-sync', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        // One wrong password must not lock every staff member on the shop's
        // shared internet connection. Each account still gets its own cap.
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(10)->by('login-email|'.$email.'|'.$request->ip()),
                Limit::perMinute(60)->by('login-ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            $native = $request->is('api/*')
                || strcasecmp((string) $request->headers->get('X-MDelight-App'), 'android') === 0;
            $max = $native
                ? (int) config('registration.native_attempts_per_ip_per_hour', 15)
                : (int) config('registration.attempts_per_ip_per_hour', 10);

            return Limit::perHour(max(1, $max))
                ->by('register-attempt|'.($native ? 'native' : 'web').'|'.$request->ip())
                ->response(function (Request $request, array $headers) {
                    $retry = (int) ($headers['Retry-After'] ?? 60);
                    $message = \App\Support\RegistrationGuard::retryMessage(
                        'Too many signup attempts.',
                        $retry
                    );

                    if ($request->expectsJson() || $request->is('api/*')) {
                        return response()->json([
                            'success' => false,
                            'message' => $message,
                            'retry_after' => $retry,
                        ], 429, $headers);
                    }

                    return redirect()->back()->withErrors(['email' => $message])->withInput();
                });
        });

        Gate::define('manage_users', function ($user) {
            return $user->hasPermission('manage_users');
        });

        Gate::define('manage_delivery_locations', function ($user) {
            return $user->hasPermission('manage_delivery_locations');
        });

        Gate::define('manage_bank_accounts', function ($user) {
            return $user->hasPermission('manage_bank_accounts');
        });

        Gate::define('process_orders', function ($user) {
            return $user->hasPermission('process_orders');
        });

        Gate::define('modify_items', function ($user) {
            return $user->hasPermission('modify_items');
        });

        Gate::define('manage_categories', function ($user) {
            return $user->hasPermission('manage_categories');
        });

        Gate::define('view_sync', function ($user) {
            return $user->hasPermission('view_sync');
        });

        Gate::define('manage_payment_settings', function ($user) {
            return $user->hasPermission('manage_payment_settings');
        });

        Gate::define('view_revenue', function ($user) {
            return $user->hasPermission('view_revenue');
        });

        Gate::define('manage_complaints', function ($user) {
            return $user->hasPermission('manage_complaints');
        });

        Gate::define('manage_discounts', function ($user) {
            return $user->hasPermission('manage_discounts');
        });

        Gate::define('manage_chat', function ($user) {
            return $user->hasPermission('manage_chat');
        });

        View::composer('*', function ($view) {
            if ($view->offsetExists('activePaymentSettings')) {
                return;
            }
            try {
                $view->with('activePaymentSettings', PaymentSettings::getActive());
            } catch (\Throwable $e) {
                $view->with('activePaymentSettings', null);
            }
        });

        View::composer('layouts.main', function ($view) {
            try {
                if (Auth::check()) {
                    $cartCount = CartItem::where('user_id', Auth::id())->sum('quantity');
                } else {
                    $cartCount = CartItem::where('session_id', session()->get('cart_session_id'))->sum('quantity');
                }
                $view->with('cartCount', $cartCount);
            } catch (\Throwable $e) {
                $view->with('cartCount', 0);
            }

            try {
                $view->with('announcementBanners', AnnouncementBanner::playing()->get()
                    ->map(fn (AnnouncementBanner $banner) => $banner->toPublicArray())
                    ->values());
            } catch (\Throwable $e) {
                $view->with('announcementBanners', collect());
            }

            try {
                $view->with('navCategories', Category::where('is_active', true)
                    ->where('show_on_home', true)
                    ->whereHas('items')
                    ->orderBy('name')
                    ->get());
            } catch (\Throwable $e) {
                $view->with('navCategories', collect());
            }
        });
    }
}