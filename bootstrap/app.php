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
        // Регистрируем алиасы middleware
        $middleware->alias([
            'nickname' => \App\Http\Middleware\EnsureNicknameIsSet::class,
            'admin'    => \App\Http\Middleware\IsAdmin::class,
        ]);
    })
    ->withProviders([
        //App\Providers\GameSettingsServiceProvider::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();