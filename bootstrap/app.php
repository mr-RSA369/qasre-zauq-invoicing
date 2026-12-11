<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// A globally defined value turns Electron into plain Node.js. Remove it only
// for NativePHP's rapid local development command; release builds are untouched.
if (PHP_SAPI === 'cli' && in_array('native:run', $_SERVER['argv'] ?? [], true)) {
    putenv('ELECTRON_RUN_AS_NODE');
    unset($_ENV['ELECTRON_RUN_AS_NODE'], $_SERVER['ELECTRON_RUN_AS_NODE']);
}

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
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
