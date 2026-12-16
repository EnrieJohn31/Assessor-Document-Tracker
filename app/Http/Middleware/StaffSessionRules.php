<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffSessionRules
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('login.store')) {
            $request->merge(['remember' => false]);
        }

        if (
            $request->user()?->must_change_password
            && ! $request->routeIs('password.initial.*', 'logout')
        ) {
            return to_route('password.initial.edit', status: 303);
        }

        return $next($request);
    }
}
