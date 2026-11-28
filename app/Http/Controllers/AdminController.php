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

        // Un collaborateur ne peut pas se bloquer lui-même.
        abort_if((int) $id === (int) auth('admin')->id(), 403, 'Vous ne pouvez pas bloquer votre propre compte.');
        $admin = Administrateur::findOrFail($id);
        $admin->isActif = 0;
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Collaborateur banni du système.");
    }
    function unblock($id){

        $admin = Administrateur::findOrFail($id);
        $admin->isActif = 1;
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Collaborateur débloqué du système.");
    }

    function modifier($id){
        $admin = Administrateur::findOrFail($id);
        return view('adminView.colab.edit',['admin'=>$admin]);
    }

    function modifierSave(Request $req){

        $req->validate([
            'role'=>['required', 'in:1,2,3'],
            'pseudo'=> ['required' , 'string' , 'max:60'],
            'id'=>['required' , 'numeric', 'min:1' ],
        ]);

        $admin = Administrateur::findOrFail($req['id']);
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
            'role'=>['required', 'in:1,2,3'],
            'pseudo'=> ['required' , 'string' , 'max:60'],
            'email'=>['required' , 'email', 'max:255', 'unique:administrateurs,email'],
            'mdp'=> ['required' , 'string', 'min:10', 'regex:/[a-zA-Z]/', 'regex:/[0-9]/'],
            'mdp1'=> ['required' , 'same:mdp'],
        ], ['mdp1.same' => 'Les deux mots de passe ne correspondent pas.', 'mdp.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.']);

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
