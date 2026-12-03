<?php

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\CategorieController;
use Illuminate\Support\Facades\Route;
use App\Providers\FortifyServiceProvider;

use App\Http\Controllers\user\PageController as PageController;
use App\Http\Controllers\user\AlerteController as AlerteController;
use App\Http\Controllers\user\OffreController as OffreController;
use App\Http\Controllers\user\CompteController as CompteController;
use App\Http\Controllers\user\AbonnementController as AbonnementController;

use App\Http\Controllers\user\FTController as FTController;
use App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/



Route::get('/', [PageController::class, 'welcome'])
->name('welcome');

// ── Parcours prospect imposé par le client (refonte, novembre 2026) :
//    créer une alerte → choisir sa formule → créer son compte → payer → connexion automatique → alertes.
//    Plus d'inscription gratuite ni d'essai. Un client connecté saute les étapes déjà faites.
Route::controller(\App\Http\Controllers\user\AlertFlowController::class)->group(function () {
    Route::get('creer-une-alerte', 'criteria')->name('alerte');
    Route::post('creer-une-alerte', 'saveCriteria')->name('alerte.flow.save');
    Route::get('tarifs', 'pricing')->name('tarifs');
    Route::post('tarifs', 'choosePack')->name('tarifs.choose');
    Route::get('creer-mon-compte', 'account')->name('flow.compte');
    Route::post('creer-mon-compte', 'createAccount')->middleware('throttle:10,1')->name('flow.compte.save');
    Route::middleware('auth:web')->group(function () {
        Route::get('paiement', 'payment')->name('flow.paiement');
        Route::post('paiement', 'pay')->middleware('throttle:10,1')->name('flow.paiement.go');
    });
});
// Relances des inscrits sans abonnement : « M'abonner » (connexion puis choix de la formule) et désinscription en un clic.
Route::get('m-abonner', fn () => redirect()->route('tarifs'))->middleware('auth:web')->name('relances.abonner');
Route::get('relances/arreter/{user}', function (int $user) {
    \Illuminate\Support\Facades\DB::table('users')->where('id', $user)->whereNull('relances_stop_at')->update(['relances_stop_at' => now()]);
    return redirect()->route('welcome')->with('success', "C'est noté : vous ne recevrez plus ces rappels. Vos alertes restent enregistrées dans votre compte.");
})->middleware(['signed', 'throttle:20,1'])->name('relances.stop');
// Prospection des entreprises des marchés publics (02/12/2026) : clic sur « Créer mon alerte » (suivi), désinscription
// définitive en un clic (lien et en-tête List-Unsubscribe).
Route::get('p/{token}', function (string $token) {
    // Clic noté et classé : vrai clic (navigateur) ou passage automatique (antivirus, aperçu de lien) — 03/12/2026.
    $p = \Illuminate\Support\Facades\DB::table('prospects')->where('token', $token)->first(['id']);
    if ($p) {
        rescue(fn () => app(\App\Services\Prospection\Clic::class)->noter($p, request()), null, false);
    }
    return redirect()->to(route('alerte') . '?utm_source=prospection&utm_medium=email&utm_campaign=marches-publics');
})->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('prospection.clic');
Route::match(['get', 'post'], 'prospection/stop/{token}', function (string $token) {
    $p = \Illuminate\Support\Facades\DB::table('prospects')->where('token', $token)->first(['id', 'email']);
    if ($p) {
        if ($p->email) {
            \Illuminate\Support\Facades\DB::table('prospects_desinscrits')->insertOrIgnore(['email' => $p->email, 'created_at' => now()]);
        }
        \Illuminate\Support\Facades\DB::table('prospects')->where('id', $p->id)->update(['statut' => 'desinscrit', 'updated_at' => now()]);
    }
    return request()->isMethod('post') ? response()->noContent()
        : redirect()->route('welcome')->with('success', "C'est noté : vous ne recevrez plus aucun message de prospection du Consultant.");
})->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1')->name('prospection.stop');
// Anciennes adresses d'inscription : vers le parcours.
Route::redirect('register/physique', '/creer-une-alerte')->name('register.physique');
Route::redirect('register/morale', '/creer-une-alerte')->name('register.morale');





// Pages légales (valeurs dans config/legal.php).
Route::view('mentions-legales', 'legal.mentions')->name('legal.mentions');
Route::view('conditions-generales-de-vente', 'legal.cgv')->name('legal.cgv');
Route::view('confidentialite', 'legal.confidentialite')->name('legal.confidentialite');

// Publique : les non-abonnés voient une invitation à s'abonner, la liste reste réservée aux abonnés (contrôleur).
Route::get('appels-d-offres', [PageController::class, 'lesOffres'])
    ->name('offre');


Route::get('nos-services', [PageController::class, 'lesServices'])
    ->name('pageService');

Route::get('les-formations', [PageController::class, 'lesFormations'])
    ->name('pageFormation');

Route::get('les-formations/{id}/{name}', [PageController::class, 'voirFormation'])
    ->name('formation.item');

Route::post('apels-doffres-filtres',[ OffreController::class, 'rechercher'])
    ->name('offre.recherche');

//Route::get('home', function(){ return view('userView.home'); })->middleware(['auth:web', 'verified']);

Route::middleware(['auth:web' ])->group(function() {

    // Ancienne adresse d'accueil du client : vers ses alertes.
    Route::redirect('home', '/mes-alertes')->name('home');

    Route::get('/compte',[CompteController::class , 'account'])->name('moncompte');

    Route::get('/compte-modifier',[CompteController::class , 'editAccount'])
    ->name('moncompte.edit');

    Route::post('/compte',[CompteController::class , 'saveEdit'])
    ->name('save.edit.compte');


    Route::get('/picture-modifier',[CompteController::class , 'photo'])
    ->name('moncompte.photo');

    Route::post('/picture-modifier',[CompteController::class , 'savePhoto'])
    ->name('moncompte.photo.save');

    Route::get('/picture-delete',[CompteController::class , 'deletePhoto'])
    ->name('moncompte.photo.delete');


    Route::get('/description-modifier',[CompteController::class , 'surMoi'])
    ->name('moncompte.surmoi');

    Route::post('/description-save',[CompteController::class , 'surMoiSave'])
    ->name('moncompte.surMoi.save');






    // Mes alertes : plusieurs alertes par client.
    Route::get('/mes-alertes', [AlerteController::class, 'index'])->name('mes-alertes');
    Route::post('/mes-alertes/{id}/pause', [AlerteController::class, 'toggle'])->name('mes-alertes.toggle');
    Route::delete('/mes-alertes/{id}', [AlerteController::class, 'destroy'])->name('mes-alertes.destroy');
    Route::post('/mes-abonnements/passage', [AbonnementController::class, 'passage'])->middleware('throttle:10,1')->name('abonnement.passage');
    Route::get('/mes-abonnements',[AbonnementController::class , 'mesAbonnements'])
    ->name('mesAbonnements');

    Route::post('/telecharger-ticket',[FTController::class, 'DownTicket'])
    ->name('DownTicket');

    Route::get('/mes-formations',[FTController::class , 'mesFormations'])
    ->name('mesformations');

    //Voir les pdf
    Route::get('voir-fichier/{file}', [OffreController::class, 'voirFichier'])
    ->name('voirFichier');



    Route::get('/settings',[CompteController::class , 'mesSettings'])
    ->name('mesSetting');

    // Nouvelles routes PayPlus
    Route::post('/formation/initiate/{formationId}', [\App\Http\Controllers\user\FormationTicketController::class, 'initiateFormationPayment'])->name('formation.initiate');

    Route::get('/offre/details/{id}', [OffreController::class, 'getOfferDetails']);


});

Route::get('/email/verify/{email}', [CreateNewUser::class, 'verify'])->name('email_verified');


require __DIR__.'/admin.php';



    /*Route::middleware('is_admin')->prefix('admin')->group(function() {
            Route::get(...)
    });

    Route::middleware('is_user')->prefix('user')->group(function() {
        Route::get(...)
    });*/
