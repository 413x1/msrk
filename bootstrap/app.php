<?php

use App\Exceptions\DomainException;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureDeviceSession;
use App\Http\Middleware\EnsureProfileComplete;
use App\Http\Middleware\EnsureTeacher;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            EnsureDeviceSession::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'guru' => EnsureTeacher::class,
            'profile.complete' => EnsureProfileComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || ($request->expectsJson() && ! $request->header('X-Inertia')),
        );

        // Business-rule violations: Indonesian message as a toast (Inertia) or JSON.
        $exceptions->render(function (DomainException $e, Request $request) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => $e->getMessage()], $e->status());
            }
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        });

        // Friendly error pages outside local development (ERROR_HANDLING.md).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'Sesi kedaluwarsa, silakan muat ulang.']);

                return back();
            }

            if (! app()->environment(['local', 'testing']) && in_array($status, [403, 404, 429, 500, 503], true)
                && ! ($request->expectsJson() && ! $request->header('X-Inertia'))) {
                return Inertia::render('Error', [
                    'status' => $status,
                    'message' => $status === 403 && $e->getMessage() ? $e->getMessage() : null,
                ])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
