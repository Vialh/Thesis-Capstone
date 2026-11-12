<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class PasswordConfirmationAttempts
{
    public function handle(Request $request, Closure $next)
    {
        // Share a budget across all password-confirmation actions and sessions.
        // Missing passwords cannot be guessed and remain controller validation errors.
        if (! $request->isMethodSafe() && $request->user() && $request->filled('current_password')) {
            $key = 'password-confirmation:'.$request->user()->id;
            if (RateLimiter::tooManyAttempts($key, 6)) {
                throw new ThrottleRequestsException('Too many attempts.', null, [
                    'Retry-After' => RateLimiter::availableIn($key),
                ]);
            }
            RateLimiter::hit($key, 300);
        }

        return $next($request);
    }
}
