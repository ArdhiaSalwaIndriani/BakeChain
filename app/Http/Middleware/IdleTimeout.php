<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $limit = (config('session.idle_timeout') + 2) * 60;
        $last = $request->session()->get('last_activity_at');

        if ($last && now()->timestamp - $last > $limit) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi berakhir.'], 401);
            }

            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi berakhir karena tidak ada aktivitas.']);
        }

        $request->session()->put('last_activity_at', now()->timestamp);

        return $next($request);
    }
}