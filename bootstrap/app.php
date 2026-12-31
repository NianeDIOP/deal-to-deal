<?php

use App\Http\Middleware\EnsureFeature;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSiteOpen;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\TrackPageView;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Installation sans SSH : hors du groupe « web » (ni session ni base nécessaires).
        then: fn () => \Illuminate\Support\Facades\Route::middleware([])->group(base_path('routes/installation.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            EnsureSiteOpen::class,
            TrackPageView::class,
            \App\Http\Middleware\EnsureEmailVerified::class,
        ]);

        // L'agrégateur envoie ses notifications sans jeton CSRF : elles sont vérifiées par signature.
        $middleware->validateCsrfTokens(except: ['paiement/notification/*']);

        $middleware->alias([
            'role' => EnsureRole::class,
            'super-admin' => EnsureSuperAdmin::class,
            'feature' => EnsureFeature::class,
        ]);

        // Un utilisateur déjà connecté qui ouvre /connexion est renvoyé vers son espace.
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->role->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
