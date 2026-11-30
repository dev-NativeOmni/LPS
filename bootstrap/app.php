<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\TenantMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Throwable;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel terminates HTTPS at its edge proxy; trust it so generated URLs use https.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            TenantMiddleware::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'tenant' => TenantMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $e): ?bool {
            if (getenv('LOG_CHANNEL') === 'stderr') {
                $trace = collect(explode("\n", $e->getTraceAsString()))->take(4)->implode(' | ');
                error_log(sprintf('[LPS-ERR] %s: %s (%s:%d) %s', $e::class, $e->getMessage(), $e->getFile(), $e->getLine(), $trace));

                return false;
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
