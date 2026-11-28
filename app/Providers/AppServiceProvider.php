<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\Categorie;

use App\Models\Autorite;
use App\Models\Direction;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {

    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        \Carbon\Carbon::setLocale('fr');

        // Transport « brevo » (API) pour les e-mails d'alertes.
        \Illuminate\Support\Facades\Mail::extend('brevo', fn () => (new \Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory())
            ->create(new \Symfony\Component\Mailer\Transport\Dsn('brevo+api', 'default', (string) config('services.brevo.key'))));

        // Parcours : un visiteur qui a commencé une alerte puis se connecte à un compte existant la retrouve
        // enregistrée, et continue vers la formule s'il n'a pas d'abonnement en cours.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            if ($event->guard !== 'web' || !session()->has('flow.alerte')) {
                return;
            }
            \App\Http\Controllers\user\AlertFlowController::storeAlert((int) $event->user->id, session()->pull('flow.alerte'));
            session()->put('url.intended', \App\Support\Subscription::active((int) $event->user->id) ? route('mes-alertes') : route('tarifs'));
        });

        view()->composer([ 'adminView.autorite.*' , 'adminView.direction.*' , 'adminView.offre.*' ], function ($view)
        {
            $categ = Categorie::all();
            $view->with('les_categories', $categ );
        });

        view()->composer(['adminView.offre.*'], function ($view)
        {
            $mar = DB::table('types')->where('useFor','marche')->get(['id', 'title']);
            $view->with('les_types_marches', $mar );
        });



    }
}
