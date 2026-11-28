<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

use App\Models\Administrateur;

class AdminController extends Controller
{
    /** Tableau de bord : indicateurs réels (offres, abonnés, revenus, alertes) et derniers paiements. */
    function dashBoard(){
        $today = now()->toDateString();
        $abonnes = DB::table('abonnements')->where('dateFin', '>=', now())->where(fn ($q) => $q->where('stop', false)->orWhereNull('stop'))->distinct('idUser')->count('idUser');
        return view('adminView.home', [
            'kpis' => [
                ['Appels d\'offres en cours', DB::table('offres')->where('dateExpiration', '>=', $today)->count()],
                ['Abonnés actifs', $abonnes],
                ['Clients inscrits', DB::table('users')->count()],
                ['Revenus du mois', number_format((float) DB::table('payment_transactions')->where('status', 'COMPLETED')->where('completed_at', '>=', now()->startOfMonth())->sum('amount'), 0, ',', ' ') . ' F'],
                ['Alertes envoyées (7 j)', DB::table('alerte_envois')->where('sent_at', '>=', now()->subDays(7))->count()],
                ['Alertes actives', DB::table('alertes')->where('stop', false)->count()],
            ],
            'paiements' => DB::table('payment_transactions')->leftJoin('users', 'users.id', '=', 'payment_transactions.user_id')
                ->orderByDesc('payment_transactions.created_at')->limit(8)
                ->get(['payment_transactions.*', 'users.email', 'users.nom', 'users.prenoms', 'users.nomSociete']),
            'aTraiter' => DB::table('offres')->where('isPub', 1)->whereNull('alerted_at')->count(),
        ]);
    }

    function block($id){

        $admin = Administrateur::find($id);
        $admin->isActif = 0;
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Collaborateur banni du système.");
    }
    function unblock($id){

        $admin = Administrateur::find($id);
        $admin->isActif = 1;
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Collaborateur débloqué du système.");
    }

    function modifier($id){
        $admin = Administrateur::find($id);
        return view('adminView.colab.edit',['admin'=>$admin]);
    }

    function modifierSave(Request $req){

        $req->validate([
            'role'=>['required',  'numeric'],
            'pseudo'=> ['required' , 'string' , 'max:60'],
            'id'=>['required' , 'numeric', 'min:1' ],
        ]);

        $admin = Administrateur::find($req['id']);
        $admin->name = $req['pseudo'];
        $admin->role = $req['role'];
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Modification reussie.");
    }

    function store(){
        $admin = Administrateur::all();
        return view('adminView.colab.list',['admins'=>$admin]);
    }
    function creer(){
        return view('adminView.colab.create');
    }

    function saveColab(Request $req){

        $req->validate([
            'role'=>['required',  'numeric'],
            'pseudo'=> ['required' , 'string' , 'max:60'],
            'email'=>['required' , 'string' ],
            'mdp'=> ['required' , 'string' ],
            'mdp1'=> ['required' , 'string'],
        ]);

        if( $req['mdp'] == $req['mdp1']){

            $admin = new Administrateur();
            $admin->name = $req['pseudo'];
            $admin->email = $req['email'];
            $admin->password = Hash::make($req['mdp']);
            $admin->role = $req['role'];
            $admin->isActif = 1;
            $admin->save();
            //Envoyer un mail à la personne

            return redirect()->route('admin.colab.list')
                ->with('msg-success', "Le collaborateur a été bien ajouté.");

        }else{
            return back();
        }
    }
}
