<?php

use App\Http\Middleware\EnsureRole; // FASE 0: CORE (Haekal)
use App\Http\Middleware\ForceJsonResponse; // FASE 0: CORE (Haekal)
use App\Http\Middleware\LogApiRequest; // FASE 0: CORE (Irham)
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException; // FASE 0: CORE (Haekal)
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenBlacklistedException; // FASE 0: CORE (Haekal)
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException; // FASE 0: CORE (Haekal)
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException; // FASE 0: CORE (Haekal)

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // === START FASE 0: CORE (Haekal) ===
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        $middleware->prepend(ForceJsonResponse::class);
        // === END FASE 0: CORE (Haekal) ===

        // === START FASE 0: CORE (Irham) ===
        $middleware->append(LogApiRequest::class);
        // === END FASE 0: CORE (Irham) ===
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // === START FASE 0: CORE (Haekal) ===
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => true);

        $exceptions->render(function (TokenExpiredException $e) {
            return response()->json([
                'message' => 'Token sudah kedaluwarsa.',
            ], 401);
        });

        $exceptions->render(function (TokenBlacklistedException $e) {
            return response()->json([
                'message' => 'Token sudah tidak berlaku. Silakan login kembali.',
            ], 401);
        });

        $exceptions->render(function (TokenInvalidException $e) {
            return response()->json([
                'message' => 'Token tidak valid.',
            ], 401);
        });

        $exceptions->render(function (JWTException $e) {
            return response()->json([
                'message' => 'Token tidak valid: '.$e->getMessage(),
            ], 401);
        });
        // === END FASE 0: CORE (Haekal) ===
    })->create();
