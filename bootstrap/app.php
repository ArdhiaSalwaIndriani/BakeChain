<?php

use App\Exceptions\InsufficientStockException;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\LogUserActivity;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
        
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));

        $middleware->redirectUsersTo(
            fn (Request $request) => route($request->user()->dashboardRoute())
        );

        $middleware->authenticateSessions();

        $middleware->web(append: [
            \App\Http\Middleware\IdleTimeout::class,
            LogUserActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontReport([
            InsufficientStockException::class,
        ]);

        $exceptions->report(function (Throwable $e): void {
            $request = request();
            $reference = (string) Str::uuid();

            $request->attributes->set('error_reference', $reference);

            Log::error('Error tak terduga', [
                'reference' => $reference,
                'user_id' => rescue(fn () => auth()->id(), null, false),
                'route' => $request->route()?->getName(),
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'exception' => $e,
            ]);
        })->stop();

        $exceptions->render(function (Throwable $e, Request $request) {
            if (config('app.debug')) {
                return null;
            }

            if (
                $e instanceof HttpExceptionInterface
                || $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof HttpResponseException
            ) {
                return null;
            }

            $reference = $request->attributes->get('error_reference') ?? (string) Str::uuid();

            $message = $e instanceof QueryException
                ? 'Data belum dapat diproses karena terjadi kendala pada database. Silakan coba kembali.'
                : 'Terjadi kendala saat memproses permintaan. Silakan coba kembali.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'reference' => $reference,
                ], 500);
            }

            return response()->view('errors.500', [
                'message' => $message,
                'reference' => $reference,
            ], 500);
        });
    })->create();