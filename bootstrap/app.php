<?php

declare(strict_types=1);

use App\Http\Middleware\AuthenticateDevice;
use App\Http\Middleware\IdentifyTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            IdentifyTenant::class,
        ]);

        // El cliente activo debe conocerse antes de resolver los modelos de la
        // ruta ({site}, {carrier}...), para que el global scope los filtre y un
        // registro de otro cliente dé 404.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: IdentifyTenant::class,
        );

        // API de dispositivos: la firma fija el cliente activo, también antes
        // de resolver los modelos de la ruta.
        $middleware->alias(['device' => AuthenticateDevice::class]);
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: AuthenticateDevice::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
