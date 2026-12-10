<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->status) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'Akun Anda telah dinonaktifkan.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }

        if ($request->routeIs('login')) {
            return $next($request);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
