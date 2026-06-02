<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'ensure.empleado.active' => \App\Http\Middleware\EnsureEmpleadoIsActive::class,
        ]);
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
        $exceptions->render(function (\App\Exceptions\InvalidQrException $e, \Illuminate\Http\Request $request) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        });
        $exceptions->render(function (\App\Exceptions\AlreadyCheckedInOutException $e, \Illuminate\Http\Request $request) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        });
    })->create();
