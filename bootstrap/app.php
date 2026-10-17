<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // PORTAL ORANG TUA (Fase 2 & 3) — rute terpisah agar mudah diaudit.
            Route::middleware('web')
                ->group(base_path('routes/parent.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias middleware custom (fail-closed) untuk area orang tua.
        $middleware->alias([
            'is_parent' => \App\Http\Middleware\IsParent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();