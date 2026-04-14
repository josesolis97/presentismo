<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
        // Renderizar vistas de error personalizadas para peticiones de navegador
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, $request) {
            if ($request->expectsJson()) {
                return null; // dejar que Laravel maneje JSON normalmente
            }
            $code = $e->getStatusCode();
            $view = "errors.{$code}";
            if (view()->exists($view)) {
                return response()->view($view, ['exception' => $e], $code);
            }
            // Fallback para códigos sin vista específica
            if ($code >= 500) {
                return response()->view('errors.500', ['exception' => $e], $code);
            }
            if ($code >= 400) {
                return response()->view('errors.404', ['exception' => $e], $code);
            }
        });
    })->create();
