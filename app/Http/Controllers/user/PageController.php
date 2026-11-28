<?php

namespace App\Http\Controllers\user;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\Autorite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

use App\Models\Offre;
use App\Models\Pageservice;
use App\Models\Formation;
use App\Models\Type;
use Illuminate\Support\Facades\Log;

class PageController extends Controller
{


    public function welcome()
    {
        $user = null;
        $hasActiveSubscription = false;
        $types = Type::where('useFor', 'activite')->get();
        $ac = Autorite::all();
    
        if (Auth::check()) {
            $user = Auth::user();
            $hasActiveSubscription = DB::table('abonnements')
                ->where('idUser', $user->id)
                ->where('dateFin', '>=', now())
                ->where('stop', false)
                ->exists();
        }
    
        // Récupérer toutes les offres
        $allOffres = DB::table('offres')
            ->join('categories', 'offres.categ_id', '=', 'categories.id')
            ->join('autorites', 'offres.ac_id', '=', 'autorites.id')
            ->leftJoin('offre_type', 'offres.id', '=', 'offre_type.offre_id')
            ->leftJoin('types', 'offre_type.type_id', '=', 'types.id')
            ->where('offres.dateExpiration', '>=', date('Y-m-d'))
            ->orderBy('offres.dateExpiration')
            ->get(['offres.*', 'types.title as typeTitle', 'categories.title as categTitle', 'autorites.name as autName', 'autorites.logo as logo', 'autorites.abreviation as autAbre']);
    
        // Accueil refait (novembre 2026) : 6 dernières offres et tarifs, sans le bloc d'actualités NewsAPI
        // (le Bénin n'est pas couvert par NewsAPI : l'appel échouait à chaque visite).
        return view('welcome', [
            'offres' => $allOffres->take(6),
            'types' => $types,
            'ac' => $ac,
            'hasActiveSubscription' => $hasActiveSubscription,
            'user' => $user,
            'packs' => \App\Support\Tarifs::plans(),
            'totalOffres' => $allOffres->count(),
        ]);
    }
    
    /**
     * Appels d'offres en cours, avec filtres en GET (mots-clés, autorité, type). Réservé aux abonnés ; les autres
     * voient la page avec une invitation à s'abonner au lieu d'une redirection silencieuse.
     */
    function lesOffres(\Illuminate\Http\Request $request)
    {
        $types = Type::where('useFor', 'activite')->orderBy('title')->get();
        $ac = Autorite::orderBy('name')->get();
        $filters = $request->only(['search', 'categ', 'type', 'zone']);
        $zones = \App\Models\Localite::where('actif', true)->where('type', 'departement')->orderBy('ordre')->orderBy('nom')->get();
        $locked = !\App\Support\Subscription::active(auth()->id());

        $offres = null;
        if (!$locked) {
            $typeTitle = DB::raw("(select t.title from offre_type ot join types t on t.id = ot.type_id where ot.offre_id = offres.id order by t.title limit 1) as typeTitle");
            $offres = DB::table('offres')
                ->join('categories', 'offres.categ_id', '=', 'categories.id')
                ->join('autorites', 'offres.ac_id', '=', 'autorites.id')
                ->where('offres.dateExpiration', '>=', date('Y-m-d'))
                ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('offres.titre', 'like', '%' . $v . '%')->orWhere('offres.reference', 'like', '%' . $v . '%')))
                ->when((int) ($filters['categ'] ?? 0), fn ($q, $v) => $q->where('offres.ac_id', $v))
                ->when((int) ($filters['type'] ?? 0), fn ($q, $v) => $q->where(fn ($w) => $w->where('offres.domaine_activity', $v)
                    ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('offre_type')->whereColumn('offre_type.offre_id', 'offres.id')->where('offre_type.type_id', $v))))
                ->when((int) ($filters['zone'] ?? 0), fn ($q, $v) => $q->where(fn ($w) => $w->where('offres.localite_id', $v)
                    ->orWhereIn('offres.localite_id', \App\Models\Localite::where('parent_id', $v)->select('id')))) // département et ses communes
                ->leftJoin('localites', 'localites.id', '=', 'offres.localite_id')
                ->leftJoin('types as src', 'src.id', '=', 'offres.source_id')
                ->orderBy('offres.dateExpiration')
                ->select(['localites.nom as zone', 'src.title as source','offres.id', 'offres.titre', 'offres.reference', 'offres.lieu_depot', 'offres.datePublication', 'offres.dateExpiration',
                    'offres.dateOuverture', 'offres.heureOuverture', 'offres.fichier', 'offres.nature', 'offres.procedure', 'offres.portee',
                    'offres.financement', 'offres.montant_estime', 'offres.caution', 'offres.prix_dossier', 'offres.nb_lots', 'offres.lots',
                    'offres.validite_offres', 'offres.heure_limite', 'offres.lieu_consultation', 'offres.reserve_mpme', 'categories.title as categTitle', 'autorites.logo as logo',
                    'autorites.name as autName', $typeTitle])
                ->paginate(24)->withQueryString(); // 24 = 4 lignes de 6 cartes
        }

        return view('userView.offre', compact('offres', 'types', 'ac', 'zones', 'filters', 'locked'));
    }

    function lesServices(){

        $serv = Db::table('pageservices')->where('statut',1)->get();

        return view('servicesPage',['services'=>$serv]);
    }

    function lesFormations(){
        // Formations à venir d'abord, 9 par page.
        $form = DB::table('formations')->orderByRaw('firstDate < CURDATE()')->orderBy('firstDate')
        ->paginate(9);

        //$form = Formation::all();

        return view('formationsPage',['formations'=>$form]);
    }

    public function recherche(Request $req)
{
    // Initialisation de la requête de base
    if (!auth()->check()) {
        return redirect()->route('login')->with('error', 'Vous devez être connecté pour accéder à cette page.');
    }

    // Récupérer l'utilisateur authentifié
    $user = auth()->user();

    // Vérifiez si l'utilisateur a un abonnement actif
    $has_valid_subscription = Abonnement::where('idUser', $user->id)
    ->where('dateFin', '>', now()) // Comparer la date de fin avec la date actuelle
    ->exists(); // Vérifie si un tel abonnement existe


    if (!$has_valid_subscription) {
        return redirect()->route('home')->with('error', 'Vous devez avoir un abonnement actif pour accéder à cette page.');
    }
    $query = DB::table('offres')
        ->select([
            'offres.*',
            'autorites.logo as logo',
            'types.title as typeTitle',
            'categories.title as categTitle',
            'autorites.name as autName',
            'autorites.abreviation as autAbre'
        ])
        ->join('categories', 'offres.categ_id', '=', 'categories.id')
        ->join('autorites', 'offres.autorite_id', '=', 'autorites.id') // Assurez-vous que c'est le bon champ pour l'autorité
        ->join('types', 'offres.domaine_activity', '=', 'types.id'); // Assurez-vous que c'est le bon champ pour le type de marché

    // Filtrer par titre si la recherche n'est pas vide
    if ($req['search'] != null) {
        $query->where('offres.titre', 'like', '%' . $req['search'] . '%');
    }

    // Filtrer par catégorie si une catégorie spécifique est sélectionnée
    if ($req['categorie'] > 0) {
        $query->where('offres.categ_id', '=', $req['categorie']);
    }

    // Filtrer par autorité si une autorité spécifique est sélectionnée
    if ($req['autorite'] > 0) {
        $query->where('offres.autorite_id', '=', $req['autorite']);
    }

    // Filtrer par domaine d'activité (typeMar) si un type spécifique est sélectionné
    if ($req['typeMar'] > 0) {
        $query->where('types.id', '=', $req['typeMar']);
    }

    // Tri des résultats par ordre décroissant d'ID
    $query->orderByDesc('offres.id');

    // Paginer les résultats
    $resultats = $query->paginate(4);

    // Récupérer les types et les autorités pour la vue
    $types = Type::where('useFor', 'activite')->get();
    $ac = Autorite::all();

    // Retourner la vue avec les résultats de recherche
    return view('resultats', [
        'offres' => $resultats,
        'search' => $req['search'],
        'categ' => $req['categorie'],
        'types' => $types,
        'ac' => $ac,
        'type' => $req['typeMar'],
    ]);
}

    

    function voirFormation($id , $name){
        $form = Formation::findOrFail($id);
        return view('formationItem',['formation'=>$form]);
    }


}
