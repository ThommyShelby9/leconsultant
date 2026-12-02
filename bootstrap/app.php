<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            // Retours et pages de paiement (PayPlus) : groupe web, préfixe /payment.
            Route::prefix('payment')->middleware('web')->group(base_path('routes/payment.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'verAuth' => \App\Http\Middleware\verAuth::class,
            'subscription' => \App\Http\Middleware\CheckSubscription::class,
            'admin.role' => \App\Http\Middleware\AdminAccess::class,
        ]);
        // Comptes désactivés : sessions coupées à la requête suivante (clients et collaborateurs).
        $middleware->appendToGroup('web', [\App\Http\Middleware\ClientActif::class, \App\Http\Middleware\AdminAccess::class]);
        $middleware->group('verAuthGroup', [\App\Http\Middleware\verAuth::class]);
        // Rappels serveur à serveur de PayPlus : sans jeton CSRF (le paiement est revérifié auprès de PayPlus).
        $middleware->validateCsrfTokens(except: ['payment/callback/*', 'prospection/stop/*']);
        // Visiteur non connecté : page de connexion de l'espace demandé.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin/*') ? route('admin.login') : route('login'));
        // Déjà connecté sur une page « invité » : tableau de bord de l'espace demandé.
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin/*') ? route('admin.home') : '/home');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
