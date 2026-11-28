<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentCallbackController;

/*
|--------------------------------------------------------------------------
| Payment Routes
|--------------------------------------------------------------------------
|
| Routes pour gérer les callbacks de PayPlus et les vérifications de statut
|
*/

// Page d'attente de confirmation de paiement
Route::middleware('auth')->get('waiting/{transaction}',
    [PaymentCallbackController::class, 'waitingPage'])
    ->name('payment.waiting');

// Callback pour les paiements (GET et POST pour compatibilité)
// Rappel de PayPlus : POST seulement, exclu du CSRF (bootstrap/app.php) ; jamais cru sans vérification auprès de PayPlus.
Route::post('callback/{type}/{transaction}',
    [PaymentCallbackController::class, 'handleCallback'])
    ->name('payment.callback');

// Vérification du statut d'une transaction
Route::middleware('auth')->get('status/{transaction}',
    [PaymentCallbackController::class, 'checkStatus'])
    ->name('payment.status');

// Endpoints de test pour vérifier l'accessibilité

