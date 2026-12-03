<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sin conexión con Supabase (SQLSTATE 08xxx, o 7 cuando falla al conectar).
        $exceptions->render(function (QueryException $excepcion): ?Response {
            $sinConexion = $excepcion->getConnectionName() === 'invernadero'
                && (str_starts_with((string) $excepcion->getCode(), '08') || (int) $excepcion->getCode() === 7);

            return $sinConexion ? response()->view('errors.sin-informacion', status: 503) : null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
