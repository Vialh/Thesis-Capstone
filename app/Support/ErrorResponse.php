<?php

namespace App\Support;

use Illuminate\Http\Request;

class ErrorResponse
{
    public static function loginUrl(Request $request): string
    {
        if ($request->user()) return route($request->user()->isAdmin() ? 'login.admin' : 'login');
        if ($request->is('admin', 'admin/*', 'super-admin/*') || $request->routeIs('login.admin*')) return route('login.admin');
        $preference = $request->hasSession() ? $request->session()->get('login_route') : null;
        return route($preference === 'login.admin' ? 'login.admin' : 'login');
    }

    public static function render($response, Request $request)
    {
        $status = $response->getStatusCode();
        $messages = [
            401 => ['Please sign in again', 'Your session has ended. Sign in again before continuing.'],
            403 => ['Access denied', 'You do not have permission to access this page or perform this action.'],
            404 => ['Page or item unavailable', 'This page or item may have been removed or is no longer available.'],
            405 => ['Action unavailable', 'This address does not accept that action. Return to the page and try again.'],
            419 => ['Your form has expired', 'Reload the form or sign in again. Your last submission was not retried.'],
            429 => ['Too many attempts', 'Too many attempts. Please try again in a moment.'],
            500 => ['Something went wrong', 'We could not complete this request. Please check whether your change was recorded before trying again.'],
            503 => ['The shop is busy', 'Another update is in progress. Please wait a moment and try again.'],
        ];
        if (!isset($messages[$status])) return $response;
        [$title, $message] = $messages[$status];
        $loginUrl = self::loginUrl($request);
        $backupUnavailable = $status === 404 && $request->routeIs('admin.manage.backups.safety', 'admin.manage.backups.weekly');
        if ($backupUnavailable) {
            $title = 'Backup unavailable';
            $message = 'This backup is no longer available. Return to Back Up & Recover and choose another backup.';
        }
        $retry = $status === 429 ? max(1, (int) $response->headers->get('Retry-After', 60)) : null;
        if ($retry) $message = "Too many attempts. Please try again in {$retry} seconds.";
        $headers = ['Cache-Control' => 'no-store, private'];
        foreach (['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'Allow'] as $name) {
            if ($response->headers->has($name)) $headers[$name] = $response->headers->get($name);
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'retry_after' => $retry,
                'login_url' => $loginUrl], $status, $headers);
        }
        $forms = [
            'admin.settings.update' => '/admin/settings',
            'login.submit' => '/login', 'login.admin.submit' => '/login/admin',
            'password.change.store' => '/change-password', 'password.request.store' => '/forgot-password',
            'admin.password-recovery.review' => '/admin/password-recovery',
            'super-admin.settings.pin.reset' => '/super-admin/settings/forgot-pin',
            'super-admin.settings.pin' => '/super-admin/settings/edit',
        ];
        $form = $forms[$request->route()?->getName() ?? ''] ?? null;
        if ($status === 429 && $form && $request->hasSession()) {
            return redirect($form, 303)->withErrors(['request' => $message])
                ->withInput($request->only('email', 'name'))
                ->with('request_retry', ['path' => $request->getPathInfo(), 'until' => time() + $retry])
                ->withHeaders($headers);
        }
        $list = null;
        foreach (['products', 'raw-materials', 'categories', 'sales', 'stock', 'reports'] as $section) {
            if ($request->is($section, $section.'/*')) {
                $list = ['url' => url('/'.$section), 'label' => 'Back to '.str_replace('-', ' ', $section)];
                break;
            }
        }
        if ($backupUnavailable) $list = ['url' => route('admin.manage.backups'), 'label' => 'Back to Back Up & Recover'];
        return response()->view('errors.friendly', compact('status', 'title', 'message', 'retry', 'list', 'loginUrl'), $status, $headers);
    }
}
