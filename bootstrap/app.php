<?php

use App\Http\Middleware\EnsureActiveTenant;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureValidTenantInvitation;
use App\Http\Middleware\NormalizeTextInput;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->preventRequestForgery(except: [
            'webhooks/paymongo',
            'webhook/paymongo',
        ]);
        $middleware->prepend(PreventBackHistory::class);
        $middleware->prepend(NormalizeTextInput::class);
        $middleware->alias([
            'admin' => EnsureAdministrator::class,
            'tenant.active' => EnsureActiveTenant::class,
            'tenant.invitation' => EnsureValidTenantInvitation::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (QueryException $exception, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return response()->view('errors.database', [], 500);
        });
    })->create();
