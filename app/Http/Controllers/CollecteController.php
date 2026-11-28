<?php

namespace App\Http\Controllers;

use App\Services\Collecte\Collecteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Administration › Offres collectées : file d'approbation humaine et sources surveillées (rédacteur). */
class CollecteController extends Controller
{
    public function index(Request $request)
    {
        $statut = in_array($request->statut, ['en_attente', 'approuvee', 'rejetee', 'doublon'], true) ? $request->statut : 'en_attente';
        $rows = DB::table('offres_proposees')->leftJoin('collecte_sources', 'collecte_sources.id', '=', 'offres_proposees.source_id')
            ->where('offres_proposees.statut', $statut)->orderByDesc('offres_proposees.id')
            ->select(['offres_proposees.id', 'offres_proposees.titre', 'offres_proposees.donnees', 'offres_proposees.methode', 'offres_proposees.confiance',
                'offres_proposees.url', 'offres_proposees.created_at', 'offres_proposees.offre_id', 'offres_proposees.motif_rejet', 'offres_proposees.doublon_motif', 'offres_proposees.doublon_offre_id', 'offres_proposees.doublon_proposee_id', 'collecte_sources.nom as source'])
            ->paginate(30)->withQueryString();
        $compte = DB::table('offres_proposees')->selectRaw('statut, count(*) n')->groupBy('statut')->pluck('n', 'statut');
        $ia = DB::table('ia_usages')->where('created_at', '>=', now()->startOfMonth())->selectRaw('count(*) appels, sum(jetons_entree) e, sum(jetons_sortie) s')->first();
        return view('adminView.collecte.index', compact('rows', 'statut', 'compte', 'ia'));
    }

    public function voir($id)
    {
        $p = DB::table('offres_proposees')->leftJoin('collecte_sources', 'collecte_sources.id', '=', 'offres_proposees.source_id')
            ->where('offres_proposees.id', $id)->first(['offres_proposees.*', 'collecte_sources.nom as source']);
        abort_unless($p, 404);
        return view('adminView.collecte.voir', ['p' => $p, 'd' => json_decode($p->donnees, true) ?: []]);
    }

    public function rejeter(Request $request, $id)
    {
        $data = $request->validate(['motif' => ['nullable', 'string', 'max:255']]);
        DB::table('offres_proposees')->where('id', $id)->where('statut', 'en_attente')->update([
            'statut' => 'rejetee', 'motif_rejet' => $data['motif'] ?? 'Rejetée par l\'équipe', 'revue_par' => Auth::guard('admin')->id(), 'revue_le' => now(), 'updated_at' => now()]);
        return redirect()->route('admin.collecte.index')->with('msg-success', 'Proposition rejetée.');
    }

    /** Addendum / rectificatif : nouvelles dates appliquées à l'offre déjà en ligne (pas de nouvelle offre). */
    public function appliquer($id)
    {
        $p = DB::table('offres_proposees')->where('id', $id)->where('statut', 'en_attente')->whereNotNull('doublon_offre_id')->first();
        abort_unless($p, 404);
        $d = json_decode($p->donnees, true) ?: [];
        $maj = array_filter([
            'dateExpiration' => $d['date_limite'] ?? null, 'heure_limite' => $d['heure_limite'] ?? null,
            'dateOuverture' => $d['date_ouverture'] ?? null, 'heureOuverture' => $d['heure_ouverture'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        abort_if(!$maj, 422, 'Aucune nouvelle date lue dans cet avis : modifiez l\'offre à la main.');
        DB::table('offres')->where('id', $p->doublon_offre_id)->update($maj + ['updated_at' => now()]);
        DB::table('offres_proposees')->where('id', $p->id)->update(['statut' => 'approuvee', 'offre_id' => $p->doublon_offre_id,
            'revue_par' => Auth::guard('admin')->id(), 'revue_le' => now(), 'updated_at' => now()]);
        return redirect()->route('admin.offre.see', $p->doublon_offre_id)->with('msg-success', 'Addendum appliqué : dates de l\'offre mises à jour.');
    }

    /** Outil « journal papier » : dépôt de photos ou de scans de pages, lecture par OCR. */
    public function journal()
    {
        $derniers = DB::table('offres_proposees')->join('collecte_sources', 'collecte_sources.id', '=', 'offres_proposees.source_id')
            ->where('collecte_sources.type', 'journal')->orderByDesc('offres_proposees.id')->limit(15)
            ->get(['offres_proposees.id', 'offres_proposees.titre', 'offres_proposees.statut', 'offres_proposees.confiance', 'offres_proposees.doublon_motif', 'offres_proposees.created_at']);
        return view('adminView.collecte.journal', ['derniers' => $derniers, 'ocr' => \App\Services\Collecte\Ocr::disponible(),
            'ia' => app(\App\Services\Ia\ClaudeClient::class)->disponible()]);
    }

    public function lireJournal(Request $request, \App\Services\Collecte\LecteurJournal $lecteur)
    {
        $data = $request->validate([
            'publication' => ['required', 'string', 'max:160'],
            'pages' => ['required', 'array', 'min:1', 'max:8'],
            'pages.*' => ['file', 'mimes:jpg,jpeg,png,webp,tif,tiff,pdf', 'max:15360'],
            'ia' => ['nullable', 'boolean'],
        ], [], ['pages' => 'pages', 'pages.*' => 'page', 'publication' => 'journal et date de parution']);
        @set_time_limit(600);
        $r = $lecteur->lire($request->file('pages'), $data['publication'], (bool) ($data['ia'] ?? false));
        $msg = "{$r['pages']} page(s) lue(s) : {$r['avis']} avis trouvé(s), {$r['nouveaux']} à approuver, {$r['doublons']} doublon(s) écarté(s)"
            . ($r['ia'] ? ", IA utilisée pour {$r['ia']} avis" : '') . '.';
        return redirect()->route('admin.collecte.journal')->with($r['avis'] ? 'msg-success' : 'msg-error', $r['avis'] ? $msg : 'Aucun avis reconnu sur ces pages. Vérifiez la netteté de la photo (page à plat, bien éclairée).');
    }

    public function sources()
    {
        return view('adminView.collecte.sources', ['sources' => DB::table('collecte_sources')->where('type', '!=', 'journal')->orderBy('nom')->get()]);
    }

    public function saveSource(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:collecte_sources,id'],
            'nom' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:500'],
            'type' => ['required', 'in:html,rss,pdf,api_mpbj,wp_json'],
            'methode' => ['required', 'in:parseur,ia,mixte'],
            'selecteur' => ['nullable', 'string', 'max:255'],
            'motif_lien' => ['nullable', 'string', 'max:255'],
        ]);
        $id = $data['id'] ?? null;
        unset($data['id']);
        $id ? DB::table('collecte_sources')->where('id', $id)->update($data + ['updated_at' => now()])
            : DB::table('collecte_sources')->insert($data + ['actif' => true, 'created_at' => now(), 'updated_at' => now()]);
        return redirect()->route('admin.collecte.sources')->with('msg-success', 'Source enregistrée.');
    }

    public function toggleSource($id)
    {
        $s = DB::table('collecte_sources')->where('id', $id)->first();
        abort_unless($s, 404);
        DB::table('collecte_sources')->where('id', $id)->update(['actif' => !$s->actif, 'updated_at' => now()]);
        return back()->with('msg-success', $s->actif ? 'Source mise en pause.' : 'Source réactivée.');
    }

    /** Collecte immédiate d'une source (10 avis au plus, pour un essai). */
    public function lancer($id, Collecteur $collecteur)
    {
        $s = DB::table('collecte_sources')->where('id', $id)->where('type', '!=', 'journal')->first();
        abort_unless($s, 404);
        @set_time_limit(300);
        $r = $collecteur->source($s, 10);
        return back()->with('msg-success', "{$s->nom} : {$r['trouves']} lien(s) lu(s), {$r['nouveaux']} nouvelle(s) proposition(s), {$r['erreurs']} erreur(s).");
    }
}
