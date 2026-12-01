<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $userBefore = $request->user();

        $response = $next($request);

        if ($request->isMethodSafe()) {
            return $response;
        }

        $user = $userBefore ?? $request->user();

        if ($user) {
            Log::build([
                'driver' => 'single',
                'path' => storage_path('logs/activity.log'),
            ])->info('user_activity', [
                'user_id' => $user->id,
                'role' => $user->role,
                'method' => $request->method(),
                'route' => $request->route()?->getName(),
                'path' => $request->path(),
                'status' => $response->getStatusCode(),
                'ip' => $request->ip(),
            ]);
        }

        return $response;
    }
}