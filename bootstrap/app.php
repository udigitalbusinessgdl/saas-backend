<?php

use Illuminate\Auth\Access\AuthorizationException;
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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->redirectUsersTo('/admin/dashboard');

        $middleware->alias([
            'tenant.session' => \App\Http\Middleware\IdentifyTenantFromSession::class,
            'tenant.header'  => \App\Http\Middleware\IdentifyTenantFromHeader::class,
            'tenant.belongs' => \App\Http\Middleware\EnsureUserBelongsToTenant::class,
            'super-admin'    => \App\Http\Middleware\RequireSuperAdmin::class,
            'module'         => \App\Http\Middleware\EnsureTenantHasModule::class,
            'resolve.locale' => \App\Http\Middleware\ResolveLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // Acciones no autorizadas en el admin: redirigir con mensaje claro.
        // Los API endpoints devuelven JSON automáticamente por expectsJson().
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->is('admin/*') && ! $request->expectsJson()) {
                return redirect()
                    ->back()
                    ->with('error', 'No tienes permiso para realizar esta acción.');
            }
        });

    })->create();
