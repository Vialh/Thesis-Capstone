<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MeasurePage
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);
        $databaseMs = 0.0;
        $queryCount = 0;

        DB::listen(function ($query) use (&$databaseMs, &$queryCount): void {
            $databaseMs += $query->time;
            $queryCount++;
        });

        $response = $next($request);
        $appMs = (microtime(true) - $started) * 1000;

        $response->headers->set('Server-Timing', sprintf(
            'app;dur=%.1f, db;dur=%.1f, queries;desc="%d"',
            $appMs,
            $databaseMs,
            $queryCount,
        ));

        return $response;
    }
}
