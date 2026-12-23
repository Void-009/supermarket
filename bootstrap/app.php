<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'api.admin' => \App\Http\Middleware\EnsureAdminApi::class,
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'security.headers' => \App\Http\Middleware\SecurityHeaders::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'optional.sanctum' => \App\Http\Middleware\OptionalSanctum::class,
        ]);
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\SecurityHeaders::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\SecurityHeaders::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\EnsureUserIsActive::class);
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))
        )));
        $middleware->trustProxies(
            at: $trustedProxies === [] ? ['127.0.0.1', '::1'] : $trustedProxies,
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->append(\App\Http\Middleware\SyncCleanup::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->renderable(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, $request) {
            if ($request->is('login') && ! $request->expectsJson()) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Too many sign-in attempts. Wait a minute and try again.',
                ])->onlyInput('email');
            }

            if ($request->is('register') || $request->is('api/v1/auth/register')) {
                $retry = (int) ($e->getHeaders()['Retry-After'] ?? 60);
                $message = \App\Support\RegistrationGuard::retryMessage('Too many signup attempts.', $retry);

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'retry_after' => $retry,
                    ], 429, $e->getHeaders());
                }

                return redirect()->route('register')->withErrors(['email' => $message])->withInput();
            }
        });
        $exceptions->renderable(function (\Illuminate\Auth\Access\AuthorizationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }
            if (auth()->check() && auth()->user()->isAdminOrAgent()) {
                return redirect()->route('admin.denied');
            }
            return redirect()->route('home')->with('error', 'You are not authorized to access this page.');
        });
    })->create();
