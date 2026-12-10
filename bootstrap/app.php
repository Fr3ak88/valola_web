<?php

use App\Http\Middleware\EnsureAvvAccepted;
use App\Http\Middleware\EnsureTwoFactorAuthentication;
use App\Http\Middleware\PreventDuplicateOfflineSync;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SuperadminMiddleware;
use App\Http\Middleware\TrackLastSeen;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('web', TrackLastSeen::class);
        $middleware->appendToGroup('web', EnsureTwoFactorAuthentication::class);
        $middleware->appendToGroup('web', SetLocale::class);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('customer/*')
            ? route('customer.login')
            : route('login'));

        $middleware->alias([
            'superadmin' => SuperadminMiddleware::class,
            'role' => RoleMiddleware::class,
            'avv' => EnsureAvvAccepted::class,
            'offline-sync' => PreventDuplicateOfflineSync::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
