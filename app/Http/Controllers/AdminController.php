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
        $moi = auth('admin')->user();
        $abonnes = DB::table('abonnements')->where('dateFin', '>=', now())->where(fn ($q) => $q->where('stop', false)->orWhereNull('stop'))->distinct('idUser')->count('idUser');
        return view('adminView.home', [
            // Chiffres affichés selon les permissions du collaborateur (03/12/2026).
            'kpis' => array_values(array_filter([
                ['Appels d\'offres en cours', DB::table('offres')->where('dateExpiration', '>=', $today)->count()],
                $moi->peut('clients.voir') ? ['Abonnés actifs', $abonnes] : null,
                // « Comptes » et non « clients » : la plupart n'ont pas (encore) payé (03/12/2026).
                $moi->peut('clients.voir') ? ['Comptes inscrits · ' . $abonnes . ' abonné' . ($abonnes > 1 ? 's' : ''), DB::table('users')->count()] : null,
                $moi->peut('paiements.voir') ? ['Revenus du mois', number_format((float) DB::table('payment_transactions')->where('status', 'COMPLETED')->where('completed_at', '>=', now()->startOfMonth())->sum('amount'), 0, ',', ' ') . ' F'] : null,
                ['Alertes envoyées (7 j)', DB::table('alerte_envois')->where('sent_at', '>=', now()->subDays(7))->count()],
                ['Alertes actives', DB::table('alertes')->where('stop', false)->count()],
            ])),
            'paiements' => !$moi->peut('paiements.voir') ? collect() : DB::table('payment_transactions')->leftJoin('users', 'users.id', '=', 'payment_transactions.user_id')
                ->orderByDesc('payment_transactions.created_at')->limit(8)
                ->get(['payment_transactions.*', 'users.email', 'users.nom', 'users.prenoms', 'users.nomSociete']),
            'aTraiter' => DB::table('offres')->where('isPub', 1)->whereNull('alerted_at')->count(),
        ]);
    }

    /** Rôles qu'un collaborateur peut attribuer : tous pour le super administrateur, sinon ceux qui ne dépassent pas ses droits. */
    private static function rolesAttribuables(): \Illuminate\Support\Collection
    {
        $moi = auth('admin')->user();
        return \App\Models\AdminRole::orderBy('nom')->get()->filter(fn ($r) => $moi->is_super || !array_diff((array) $r->permissions, $moi->permissions()))->values();
    }

    /** Un super administrateur ne peut être modifié ou bloqué que par un super administrateur. */
    private static function protegerSuper(Administrateur $cible): void
    {
        abort_if($cible->is_super && !auth('admin')->user()->is_super, 403, 'Seul un super administrateur peut modifier un super administrateur.');
    }

    /** Valide le rôle et le statut de super administrateur demandés. @return array{0:?int,1:bool} */
    private static function roleDemande(Request $req, ?Administrateur $cible = null): array
    {
        $moi = auth('admin')->user();
        $super = $moi->is_super && $req->boolean('is_super');
        if ($cible && $cible->is_super && !$super && Administrateur::where('is_super', true)->where('isActif', 1)->count() <= 1) {
            abort(422, 'Il doit rester au moins un super administrateur.');
        }
        $roleId = $req->filled('admin_role_id') ? (int) $req['admin_role_id'] : null;
        if (!$super) {
            abort_unless($roleId && self::rolesAttribuables()->contains('id', $roleId), 422, 'Choisissez un rôle que vous pouvez attribuer.');
        }
        return [$roleId, $super];
    }

    function block($id){

        // Un collaborateur ne peut pas se bloquer lui-même.
        abort_if((int) $id === (int) auth('admin')->id(), 403, 'Vous ne pouvez pas bloquer votre propre compte.');
        $admin = Administrateur::findOrFail($id);
        self::protegerSuper($admin);
        $admin->isActif = 0;
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Collaborateur banni du système.");
    }
    function unblock($id){

        $admin = Administrateur::findOrFail($id);
        self::protegerSuper($admin);
        $admin->isActif = 1;
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Collaborateur débloqué du système.");
    }

    function modifier($id){
        $admin = Administrateur::findOrFail($id);
        self::protegerSuper($admin);
        return view('adminView.colab.edit',['admin'=>$admin, 'roles' => self::rolesAttribuables()]);
    }

    function modifierSave(Request $req){

        $req->validate([
            'admin_role_id'=>['nullable', 'integer', 'exists:admin_roles,id'],
            'pseudo'=> ['required' , 'string' , 'max:60'],
            'id'=>['required' , 'numeric', 'min:1' ],
        ]);

        $admin = Administrateur::findOrFail($req['id']);
        self::protegerSuper($admin);
        [$roleId, $super] = self::roleDemande($req, $admin);
        $admin->name = $req['pseudo'];
        $admin->admin_role_id = $roleId;
        $admin->is_super = $super;
        $admin->save();

        return redirect()->route('admin.colab.list')
        ->with('msg-success', "Modification enregistrée : les nouveaux accès s'appliquent immédiatement.");
    }

    function store(){
        $admin = Administrateur::with('adminRole')->orderByDesc('is_super')->orderBy('name')->get();
        return view('adminView.colab.list',['admins'=>$admin]);
    }
    function creer(){
        return view('adminView.colab.create', ['roles' => self::rolesAttribuables()]);
    }

    function saveColab(Request $req){

        $req->validate([
            'admin_role_id'=>['nullable', 'integer', 'exists:admin_roles,id'],
            'pseudo'=> ['required' , 'string' , 'max:60'],
            'email'=>['required' , 'email', 'max:255', 'unique:administrateurs,email'],
            'mdp'=> ['required' , 'string', 'min:10', 'regex:/[a-zA-Z]/', 'regex:/[0-9]/'],
            'mdp1'=> ['required' , 'same:mdp'],
        ], ['mdp1.same' => 'Les deux mots de passe ne correspondent pas.', 'mdp.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.']);
        [$roleId, $super] = self::roleDemande($req);

        $admin = new Administrateur();
        $admin->name = $req['pseudo'];
        $admin->email = $req['email'];
        $admin->password = Hash::make($req['mdp']);
        $admin->role = $super ? 1 : 2; // ancien champ, conservé pour compatibilité
        $admin->admin_role_id = $roleId;
        $admin->is_super = $super;
        $admin->isActif = 1;
        $admin->save();

        return redirect()->route('admin.colab.list')
            ->with('msg-success', "Le collaborateur a été bien ajouté.");
    }
}
