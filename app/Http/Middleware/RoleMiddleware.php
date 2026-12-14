<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
                ...$roles
    ): Response {

        if (!Auth::check()) {
            Log::warning('auth.role_check_unauthenticated', [
                'route' => $request->route()?->uri() ?? $request->path(),
                'ip' => $request->ip(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        if (!Auth::user()->hasAnyRole($roles)) {
            Log::warning('auth.unauthorized_role_access', [
                'user_id' => Auth::id(),
                'route' => $request->route()?->uri() ?? $request->path(),
                'required_roles' => $roles,
                'ip' => $request->ip(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
