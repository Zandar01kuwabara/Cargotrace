<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        // Lets the Blade UI call the REST API with its session cookie (Sanctum SPA mode)
        // while external clients keep using Bearer tokens.
        $middleware->statefulApi();
        $middleware->throttleApi();

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        // One consistent JSON error format for the API: {message, code, errors?}.
        // Stack traces are never returned; unexpected errors are logged and reported as 500.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return match (true) {
                $e instanceof ValidationException => response()->json([
                    'message' => 'The given data was invalid.', 'code' => 'validation_error', 'errors' => $e->errors(),
                ], 422),
                $e instanceof AuthenticationException => response()->json([
                    'message' => 'Unauthenticated.', 'code' => 'unauthenticated',
                ], 401),
                $e instanceof AuthorizationException || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403) => response()->json([
                    'message' => $e->getMessage() ?: 'This action is unauthorized.', 'code' => 'forbidden',
                ], 403),
                $e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException => response()->json([
                    'message' => 'Resource not found.', 'code' => 'not_found',
                ], 404),
                $e instanceof BusinessRuleException => response()->json([
                    'message' => $e->getMessage(), 'code' => $e->errorCode(),
                ], 422),
                $e instanceof TokenMismatchException => response()->json([
                    'message' => 'CSRF token mismatch.', 'code' => 'csrf_mismatch',
                ], 419),
                $e instanceof HttpExceptionInterface => response()->json([
                    'message' => $e->getMessage() ?: 'HTTP error.', 'code' => 'http_error',
                ], $e->getStatusCode(), $e->getHeaders()),
                default => response()->json([
                    'message' => 'Server error. Please try again later.', 'code' => 'server_error',
                ], 500),
            };
        });
    })->create();
