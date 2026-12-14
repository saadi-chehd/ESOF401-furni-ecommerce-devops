<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ApiAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) {
            return $next($request);
        }

        $username = $request->getUser();
        if ($username !== null && $username !== '') {
            $authenticated = Auth::guard('web')->once([
                'email' => $username,
                'password' => (string) $request->getPassword(),
            ]);

            if ($authenticated) {
                return $next($request);
            }

            Log::warning('api.auth.failed', [
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        Log::warning('api.auth.missing', [
            'method' => $request->method(),
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        return response()->json(['message' => 'Unauthenticated.'], 401);
    }
}
