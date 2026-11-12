<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RequirePasswordChange;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render terminates HTTPS before forwarding requests to Apache.
        $middleware->trustProxies(at: '*', headers:
            \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) => route(
            $request->hasSession() && $request->session()->get('login_route') === 'login.admin' ? 'login.admin' : 'login'
        ));
        $middleware->web(append: [
            \App\Http\Middleware\PreserveBackgroundFlash::class,
            EnsureActiveAccount::class,
            \App\Http\Middleware\ExpireIdleSession::class,
            \App\Http\Middleware\EnsureSingleAccountSession::class,
            \App\Http\Middleware\PasswordConfirmationAttempts::class,
            \App\Http\Middleware\ShopDataProtection::class,
            \App\Http\Middleware\MeasurePage::class,
        ]);
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'password.changed' => RequirePasswordChange::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['pin', 'pin_confirmation', 'current_pin', 'current_password', 'password', 'password_confirmation']);
        $exceptions->render(function (\Illuminate\Contracts\Cache\LockTimeoutException $error) {
            abort(503, 'Another update is in progress. Please wait a moment and try again.');
        });
        $exceptions->respond(function ($response, $error, $request) {
            return \App\Support\ErrorResponse::render($response, $request);
        });
    })->create();
