<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class LoginAttempts
{
    public function handle(Request $request, Closure $next)
    {
        $scope = $request->route()->getName();
        $network = 'login-network:'.hash('sha256', $scope.'|'.$request->ip());
        $email = $request->input('email');
        $account = 'login-account:'.hash('sha256', $scope.'|'.mb_strtolower(trim(is_string($email) ? $email : '')));
        foreach ([$network => 30, $account => 6] as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw new ThrottleRequestsException('Too many attempts.', null, ['Retry-After' => RateLimiter::availableIn($key)]);
            }
        }
        // The broader network budget counts every submission, including malformed requests.
        RateLimiter::hit($network, 300);
        RateLimiter::hit($account, 300);
        $response = $next($request);
        if ($request->user()) RateLimiter::clear($account);
        return $response;
    }
}
