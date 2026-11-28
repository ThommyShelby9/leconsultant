<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Abonnement;
use App\Models\User;
use App\Models\Pack;
use App\Services\PaymentService;
use App\Support\Alert;

class AbonnementController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }


    /** Mon abonnement : période en cours (y compris un renouvellement déjà payé) et historique des paiements. */
    function mesAbonnements(){
        $liste = DB::table('abonnements')->leftJoin('packs', 'packs.id', 'abonnements.typePack')
            ->where('abonnements.idUser', Auth::id())->orderByDesc('abonnements.dateFin')
            ->get(['abonnements.*', 'packs.titre', 'packs.prix', 'packs.nombre', 'packs.modalite']);
        $finActive = $liste->filter(fn ($a) => !$a->stop && \Carbon\Carbon::parse($a->dateFin)->endOfDay()->isFuture())->max('dateFin');
        return view('userView.account.mesA', [
            'abonnements' => $liste, 'finActive' => $finActive,
            'courant' => \App\Support\Tarifs::courant(Auth::id()),
            'devis' => \App\Support\Tarifs::devisPassage(Auth::id()),
            'nbAlertes' => DB::table('alertes')->where('idUser', Auth::id())->where('stop', false)->count(),
        ]);
    }

    /** Passage à la formule supérieure : on paie seulement la différence, au prorata des jours restants. */
    public function passage(\Illuminate\Http\Request $request)
    {
        $data = $request->validate(['telephone' => ['required', 'regex:/^\+?[0-9 ]{8,16}$/']], ['telephone.regex' => 'Numéro Mobile Money invalide.']);
        $devis = \App\Support\Tarifs::devisPassage(Auth::id());
        if (!$devis) {
            return redirect()->route('mesAbonnements')->with('error', 'Aucun passage de formule possible pour le moment.');
        }
        $result = $this->paymentService->initiateSubscriptionPayment(Auth::id(), $devis['montant'], $data['telephone'], $devis['cible']->id,
            ['passage_de' => $devis['abonnement']->id]);
        if (!($result['success'] ?? false) || empty($result['redirect_url'])) {
            return back()->with('error', 'Le paiement n\'a pas pu démarrer. Réessayez dans un instant.');
        }
        return redirect()->away($result['redirect_url']);
    }



}
