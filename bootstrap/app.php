<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'User not found.',
                    'message' => 'The requested user account does not exist or has been removed.'
                ], 404);
            }
        });

        // Handle database unique constraint violations (race conditions)
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->is('api/*')) {
                $sqlState = $e->errorInfo[0] ?? null;

                // Unique constraint violation (PostgreSQL: 23505)
                if ($sqlState === '23505') {
                    return response()->json([
                        'error' => 'Duplicate entry.',
                        'message' => 'The email or phone number is already in use. Please try again with different values.'
                    ], 409);
                }

                // Deadlock detected (PostgreSQL: 40P01)
                if ($sqlState === '40P01') {
                    return response()->json([
                        'error' => 'Conflict.',
                        'message' => 'A conflict occurred. Please try again.'
                    ], 409);
                }
            }
        });
    })->create();
