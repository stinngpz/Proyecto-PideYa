<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'rol' => \App\Http\Middleware\VerificarRol::class,
            'sincache' => \App\Http\Middleware\SinCache::class,
            'aprobado' => \App\Http\Middleware\RepartidorAprobado::class,
            'comercio.aprobado' => \App\Http\Middleware\ComercioAprobado::class,
    ]);
        $middleware->append(\App\Http\Middleware\CabecerasSeguridad::class);
        // En Railway el https llega por un proxy; sin esto los enlaces y la sesión salen con http
        $middleware->trustProxies(at: '*');

        $middleware->redirectUsersTo(fn() => route('panel'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // En la API los errores siempre salen en JSON (también desde Postman sin el header Accept)
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
