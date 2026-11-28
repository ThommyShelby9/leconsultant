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
        return view('userView.account.mesA', ['abonnements' => $liste, 'finActive' => $finActive]);
    }



}
