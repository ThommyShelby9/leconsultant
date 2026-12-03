<?php
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

//use App\Http\Controllers\admin\CurrencyController as AdminCurrencyController;

use App\Http\Controllers\CategorieController;
use App\Http\Controllers\AutoriteController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DirectionController;
use App\Http\Controllers\AjaxController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\TypeController;
use App\Http\Controllers\OffreController;
use App\Http\Controllers\PackController;
use App\Http\Controllers\FormationController;
use App\Http\Controllers\PageserviceController;
use App\Http\Controllers\OffreController as ControllersOffreController;


// Toutes les pages : contrôle des permissions par la liste centrale App\Support\AdminPermissions (03/12/2026).
Route::prefix('admin')->name('admin.')->middleware('admin.role')->group(function(){
    // ── Pages ajoutées par la refonte (novembre 2026) ──
    Route::middleware('auth:admin')->controller(\App\Http\Controllers\AdminToolsController::class)->group(function () {
        Route::get('mot-de-passe', 'password')->name('password');
        Route::post('mot-de-passe', 'savePassword')->middleware('throttle:10,1')->name('password.save');
        Route::get('paiements', 'paiements')->name('paiement.list');
        Route::post('clients/{id}/activation', 'toggleClient')->name('client.toggle');
        Route::get('clients/{id}', 'client')->whereNumber('id')->name('client.show');
        Route::get('mails', 'mails')->name('mail.list');
        Route::get('zones', 'zones')->name('zone.list');
        Route::post('zones', 'saveZone')->name('zone.save');
        Route::post('zones/{id}/activation', 'toggleZone')->name('zone.toggle');
        Route::post('pack/save', 'savePack')->name('pack.save');
        Route::post('pack/durees', 'saveDurees')->name('pack.durees');
        // Rôles et permissions : super administrateur uniquement (absent de la liste des permissions).
        Route::get('roles', [\App\Http\Controllers\RolesController::class, 'index'])->name('roles.index');
        Route::get('roles/nouveau', [\App\Http\Controllers\RolesController::class, 'editer'])->name('roles.nouveau');
        Route::get('roles/{id}', [\App\Http\Controllers\RolesController::class, 'editer'])->whereNumber('id')->name('roles.editer');
        Route::post('roles', [\App\Http\Controllers\RolesController::class, 'enregistrer'])->name('roles.enregistrer');
        Route::post('roles/{id}/supprimer', [\App\Http\Controllers\RolesController::class, 'supprimer'])->whereNumber('id')->name('roles.supprimer');
    });
    // Collecte automatique : file d'approbation et sources (rédacteur).
    // Prospection des entreprises des marchés publics (02/12/2026)
    Route::middleware(['auth:admin', 'admin.role'])->prefix('prospection')->name('prospection.')->controller(\App\Http\Controllers\ProspectionController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{id}', 'voir')->whereNumber('id')->name('voir');
        Route::post('/', 'creer')->middleware('throttle:30,1')->name('creer');
        Route::get('doublons', 'doublons')->name('doublons');
        Route::post('suivi', 'suivi')->middleware('throttle:6,1')->name('suivi');
        Route::post('doublons/fusionner', 'fusionner')->name('fusionner');
        Route::post('doublons/distincts', 'distincts')->name('distincts');
        Route::post('{id}/contact', 'contact')->whereNumber('id')->name('contact');
        Route::post('{id}/envoyer', 'envoyer')->whereNumber('id')->middleware('throttle:20,1')->name('envoyer');
        Route::post('{id}/rejeter', 'rejeter')->whereNumber('id')->name('rejeter');
    });

    Route::middleware(['auth:admin', 'admin.role'])->prefix('collecte')->name('collecte.')->controller(\App\Http\Controllers\CollecteController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('sources', 'sources')->name('sources');
        Route::post('sources', 'saveSource')->name('sources.save');
        Route::post('sources/{id}/activation', 'toggleSource')->name('sources.toggle');
        Route::post('sources/{id}/lancer', 'lancer')->middleware('throttle:6,1')->name('sources.lancer');
        Route::get('{id}', 'voir')->whereNumber('id')->name('voir');
        Route::post('{id}/rejeter', 'rejeter')->whereNumber('id')->name('rejeter');
        Route::post('{id}/appliquer', 'appliquer')->whereNumber('id')->name('appliquer');
        Route::get('journal', 'journal')->name('journal');
        Route::post('journal', 'lireJournal')->middleware('throttle:10,1')->name('journal.lire');
    });


    //Route::get('/',[AdminController::class, 'dashBoard']   )->middleware('auth:admin');

    //Tableau de bord de l'admin
    Route::get('home', [AdminController::class, 'dashBoard']  )
        ->middleware('auth:admin')->name('home');

    //Login de l'admin
    Route::get('login', function(){ return view( 'adminView.login'); } )
        ->middleware('guest:admin')->name('login');

    //Verification du  login de l'admin
    $limiter = config('fortify.limiters.login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware(array_filter([
            'guest:admin',
            $limiter ? 'throttle:'.$limiter : null,
        ]))->name('login.store');

    //Deconnexion de l'admin
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');




    //Les catégorie d'AC
    Route::group(['prefix'=>'categories', 'middleware'=>'admin.role'], function(){

        Route::get('list', [CategorieController::class , 'store'] )
        ->middleware('auth:admin')
        ->name('categorie.list');

        Route::post('add', [CategorieController::class , 'add'] )
            ->middleware('auth:admin')
            ->name('categorie.add');

        Route::get('edit/{id}', [CategorieController::class , 'edit'] )
            ->middleware('auth:admin')
            ->name('categorie.edit')
            ->where("id","[0-9]+");

        Route::post('save', [CategorieController::class , 'edit_save'] )
            ->middleware('auth:admin')
            ->name('categorie.edit.save');

        Route::delete('admin/delete/{id}', [CategorieController::class, 'delete'])
        ->middleware('auth:admin')
        ->name('ca.delete');

    });

    //Les autorités contractantes
    Route::group(['prefix'=>'authority', 'middleware'=>'admin.role'], function(){

        Route::get('list', [AutoriteController::class , 'store'] )
            ->middleware('auth:admin')
            ->name('ac.list');


        Route::get('new', [AutoriteController::class , 'ajouter'] )
            ->middleware('auth:admin')
            ->name('ac.new');

        Route::post('add', [AutoriteController::class , 'add'] )
            ->middleware('auth:admin')
            ->name('ac.add');

        Route::get('edit/{id}', [AutoriteController::class , 'edit'] )
            ->middleware('auth:admin')
            ->name('ac.edit')
            ->where("id","[0-9]+");

        Route::post('save', [AutoriteController::class , 'edit_save'] )
            ->middleware('auth:admin')
            ->name('ac.edit.save');

        Route::get('see/{id}', [AutoriteController::class , 'voir'] )
            ->middleware('auth:admin')
            ->name('ac.see')
            ->where("id","[0-9]+");




        //Creer une direction ou services
        Route::get('services/new/{id}', [DirectionController::class , 'creerDirection'] )
            ->middleware('auth:admin')
            ->name('direction.new');

        Route::post('services/save', [DirectionController::class , 'saveDirection'] )
            ->middleware('auth:admin')
            ->name('direction.new.save');

    });

     //Liste des directions ou services
    Route::group(['prefix'=>'services', 'middleware'=>'admin.role'], function(){

        Route::get('list', [DirectionController::class , 'store'] )
        ->middleware('auth:admin')
        ->name('direction.list');

        Route::get('create', [DirectionController::class , 'createDirection'] )
        ->middleware('auth:admin')
        ->name('direction.create');

        Route::get('edit/{id}', [DirectionController::class , 'modifierDirection'] )
            ->middleware('auth:admin')
            ->name('direction.edit')
            ->where("id","[0-9]+");

        Route::post('save', [DirectionController::class , 'saveModif'] )
            ->middleware('auth:admin')
            ->name('direction.edit.save');
    });

    //Les utilisateurs
    Route::group(['prefix'=>'clients', 'middleware'=>'admin.role'], function(){

        Route::get('list', [UserController::class , 'store'] )
            ->middleware('auth:admin')
            ->name('client.list');

    });

    //Les administrateurs
    Route::group(['prefix'=>'collabo', 'middleware'=>'admin.role'], function(){

        Route::get('list', [AdminController::class , 'store'] )
            ->middleware('auth:admin')
            ->name('colab.list');

        Route::get('new', [AdminController::class , 'creer'] )
            ->middleware('auth:admin')
            ->name('colab.new');

        Route::post('save', [AdminController::class , 'saveColab'] )
            ->middleware('auth:admin')
            ->name('colab.save');

        Route::get('edit/{id}', [AdminController::class , 'modifier'] )
            ->middleware('auth:admin')
            ->name('colab.edit')
            ->where("id","[0-9]+");

        Route::post('edit-save',[AdminController::class , 'modifierSave'] )
            ->middleware('auth:admin')
            ->name('colab.edit.save');

        Route::post('block/{id}', [AdminController::class , 'block'] )
            ->middleware('auth:admin')
            ->name('colab.block')
            ->where("id","[0-9]+");

        Route::post('unblock/{id}', [AdminController::class , 'unblock'] )
            ->middleware('auth:admin')
            ->name('colab.unblock')
            ->where("id","[0-9]+");



    });

    //Les types
    Route::group(['prefix'=>'type', 'middleware'=>'admin.role'], function(){

        Route::get('list', [TypeController::class , 'store'] )
            ->middleware('auth:admin')
            ->name('type.list');

        Route::get('create', [TypeController::class , 'creer'] )
                ->middleware('auth:admin')
                ->name('type.new');

        Route::post('save', [TypeController::class , 'saveType'] )
                ->middleware('auth:admin')
                ->name('type.save');

        Route::get('edit/{id}', [TypeController::class , 'editer'] )
                ->middleware('auth:admin')
                ->name('type.edit')
                ->where("id","[0-9]+");

        Route::post('save/edit', [TypeController::class , 'saveEdit'] )
            ->middleware('auth:admin')
            ->name('type.save.edit');


        Route::delete('/admin/type/delete/{id}', [TypeController::class, 'delete'])
        ->middleware('auth:admin')
        ->name('da.delete');



    });

    //Les abonnements
    Route::group(['prefix'=>'pack', 'middleware'=>'admin.role'], function(){

        Route::get('list',[PackController::class, 'storePack'] )
            ->middleware('auth:admin')
            ->name('pack.list');

        Route::get('edit/{id}',[PackController::class, 'EditPack'] )
                ->middleware('auth:admin')
                ->name('pack.edit')
                ->where("id","[0-9]+");

        Route::get('new',[PackController::class, 'newPack'] )
                ->middleware('auth:admin')
                ->name('pack.new');

        Route::post('save/edit', [\App\Http\Controllers\AdminToolsController::class, 'savePack'])
                ->middleware('auth:admin')
            ->name('pack.edit.save');

    });

    //Les offres
    Route::group(['prefix'=>'offre', 'middleware'=>'admin.role'], function(){

        Route::get('list', [OffreController::class , 'storeOffre'] )
            ->middleware('auth:admin')
            ->name('offre.list');

        Route::get('publier', [OffreController::class , 'publierOffre'] )
                ->middleware('auth:admin')
                ->name('offre.new');

        Route::post('save', [OffreController::class , 'saveOffre'] )
                ->middleware('auth:admin')
                ->name('offre.save');

        Route::get('edit/{id}', [OffreController::class , 'editer'] )
                ->middleware('auth:admin')
                ->name('offre.edit')
                ->where("id","[0-9]+");

        Route::post('saveedit', [OffreController::class , 'saveEdit'] )
            ->middleware('auth:admin')
            ->name('offre.save.edit');

        Route::get('see/{id}', [OffreController::class , 'voir'] )
            ->middleware('auth:admin')
            ->name('offre.see')
            ->where("id","[0-9]+");
        
        Route::get('fichier/{id}', [OffreController::class, 'fichier'])->middleware('auth:admin')->name('offre.fichier');
        Route::delete('/admin/offre/delete/{id}', [OffreController::class, 'delete'])
        ->middleware('auth:admin')
        ->name('offre.delete');


    });

    //Les formations
    Route::group(['prefix'=>'formations', 'middleware'=>'admin.role'],function(){

        Route::get('list',[FormationController::class , 'store'])
        ->middleware('auth:admin')
        ->name('formation.list');

        Route::get('new',[FormationController::class , 'publier'])
        ->middleware('auth:admin')
        ->name('formation.new');

        Route::post('save',[FormationController::class , 'enregistrer'])
        ->middleware('auth:admin')
        ->name('formation.save');

        Route::get('edit/{id}',[FormationController::class , 'editer'])
        ->middleware('auth:admin')
        ->name('formation.edit')
        ->where("id","[0-9]+");

        Route::post('save-edit',[FormationController::class , 'saveEdit'])
        ->middleware('auth:admin')
        ->name('formation.edit.save');

        Route::get('see/{id}',[FormationController::class , 'voir'])
        ->middleware('auth:admin')
        ->name('formation.see')
        ->where("id","[0-9]+");

        Route::get('participant/{id}',[FormationController::class , 'participant'])
        ->middleware('auth:admin')
        ->name('formation.participant')
        ->where("id","[0-9]+");

    });


});

// Rôle 3 (gestion du site) ou tous les droits.
Route::prefix('admin/site-web')->name('adminSite.')->middleware(['auth:admin', 'admin.role'])->group(function(){

    Route::get('services/list',[PageserviceController::class, 'store'])
    ->middleware('auth:admin')
    ->name('services.list');

    Route::get('services/create',function(){ return view('adminView.site_web.services.create') ;})
    ->middleware('auth:admin')
    ->name('services.new');

    Route::post('services/save',[PageserviceController::class, 'enregistrer'])
    ->middleware('auth:admin')
    ->name('services.save');

    Route::get('services/edit/{id}',[PageserviceController::class, 'editer'])
    ->middleware('auth:admin')->where('id',"[1-9]+")
    ->name('services.edit');

    Route::post('services/save-edit',[PageserviceController::class, 'saveEdit'])
    ->middleware('auth:admin')
    ->name('services.edit.save');

    Route::post('/hidden-service/{id}', [PageserviceController::class, 'cacher'] )
    ->middleware('auth:admin')
    ->name('hide.service');

    Route::post('/show-service/{id}', [PageserviceController::class, 'montrer'] )
    ->middleware('auth:admin')
    ->name('show.service');

});


Route::post('/ajax-ac',[AjaxController::class , 'afficher_autorite']  )
->name('ajax-ac');

Route::post('/ajax-direction',[AjaxController::class , 'afficher_direction']  )
->name('afficher-direction');

?>
