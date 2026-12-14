<?php

use App\Http\Middleware\EnsureAccessPassword;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureUserNotFrozen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'access.password' => EnsureAccessPassword::class,
            'superadmin' => EnsureSuperAdmin::class,
        ]);

        $middleware->appendToGroup('web', EnsureUserNotFrozen::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (($request->is('m') || $request->is('m/*')) && ! $request->expectsJson() && ! $request->is('api/*')) {
                return response()->view('public.404', [], 404);
            }

            return null;
        });
    })->create();
