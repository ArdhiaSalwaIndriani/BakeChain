<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class HandleSupplierErrors
{
    public function handle(Request $request, Closure $next)
    {
        try {
            return $next($request);
        } catch (ValidationException|AuthenticationException|AuthorizationException|ModelNotFoundException|HttpResponseException|ThrottleRequestsException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            $reference = (string) Str::uuid();

            Log::error('Supplier request failed.', [
                'reference' => $reference,
                'user_id' => $request->user()?->id,
                'route' => $request->route()?->getName(),
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            report($exception);

            $message = $exception instanceof QueryException
                ? 'Data belum dapat diproses karena terjadi kendala pada database. Silakan coba kembali.'
                : 'Terjadi kendala saat memproses permintaan. Silakan coba kembali.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'reference' => $reference,
                ], 500);
            }

            if ($request->isMethod('GET')) {
                return response()->view('errors.supplier', [
                    'message' => $message,
                    'reference' => $reference,
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput($request->except([
                    'password',
                    'password_confirmation',
                    'current_password',
                    'profile_photo',
                    '_token',
                ]))
                ->withErrors([
                    'system' => $message.' Kode referensi: '.$reference,
                ]);
        }
    }
}