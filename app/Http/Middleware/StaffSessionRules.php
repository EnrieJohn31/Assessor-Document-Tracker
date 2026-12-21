<?php

namespace App\Http\Middleware;

use App\Modules\Identity\StaffSessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StaffSessionRules
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('login.store')) {
            $request->merge(['remember' => false]);
        }

        $user = $request->user();
        if ($user && (! $user->canSignIn() || $request->session()->get(StaffSessions::VERSION) !== $user->access_version)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login', status: 303);
        }

        if ($user?->must_change_password && ! $request->routeIs('password.initial.*', 'logout')) {
            if ($request->routeIs('documents.scan')) {
                $request->session()->put('url.intended', route('documents.scan', [
                    'token' => $request->route('token'),
                ], absolute: false));
            }

            return to_route('password.initial.edit', status: 303);
        }

        return $next($request);
    }
}
