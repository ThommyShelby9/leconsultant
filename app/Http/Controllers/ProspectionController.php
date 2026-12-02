<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Administration de la prospection (02/12/2026) : entreprises des marchés publics recueillies, contacts trouvés à
 * valider avant envoi, e-mails envoyés, clics, inscriptions et désinscriptions.
 */
class ProspectionController extends Controller
{
    public const STATUTS = ['a_valider' => 'À valider', 'valide' => 'Validés (en file d\'envoi)', 'envoye' => 'Contactés', 'inscrit' => 'Devenus clients',
        'nouveau' => 'Sans contact', 'desinscrit' => 'Désinscrits', 'rejete' => 'Écartés'];

    public function index(Request $request)
    {
        $statut = array_key_exists((string) $request->statut, self::STATUTS) ? $request->statut : 'a_valider';
        $rows = DB::table('prospects')->where('statut', $statut)
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('raison_sociale', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%")))
            ->orderByDesc('dernier_marche_le')->orderByDesc('id')->paginate(30)->withQueryString();
        $compte = DB::table('prospects')->groupBy('statut')->selectRaw('statut, count(*) n')->pluck('n', 'statut');
        $mois = now()->startOfMonth();
        $kpi = [
            'entreprises' => DB::table('prospects')->count(),
            'a_chercher' => DB::table('prospects')->where('enrichissement', 'a_faire')->count(),
            'trouves' => DB::table('prospects')->where('enrichissement', 'trouve')->count(),
            'envoyes_mois' => DB::table('prospect_envois')->where('statut', 'envoye')->where('sent_at', '>=', $mois)->count(),
            'clics' => DB::table('prospects')->whereNotNull('clic_le')->count(),
            'inscrits' => (int) ($compte['inscrit'] ?? 0),
            'desinscrits' => DB::table('prospects_desinscrits')->count(),
            'recherches_mois' => DB::table('prospects')->where('enrichi_le', '>=', $mois)->count(),
            'cle' => (string) config('prospection.brave_key') !== '',
        ];
        $envois = DB::table('prospect_envois')->join('prospects', 'prospects.id', '=', 'prospect_envois.prospect_id')->orderByDesc('prospect_envois.sent_at')->limit(15)
            ->get(['prospect_envois.*', 'prospects.raison_sociale', 'prospects.clic_le', 'prospects.statut as pstatut']);
        return view('adminView.prospection.index', compact('rows', 'statut', 'compte', 'kpi', 'envois'));
    }

    public function voir(int $id)
    {
        $p = DB::table('prospects')->where('id', $id)->first();
        abort_unless($p, 404);
        return view('adminView.prospection.voir', [
            'p' => $p,
            'marches' => DB::table('prospect_marches')->where('prospect_id', $id)->orderByDesc('date_marche')->get(),
            'envois' => DB::table('prospect_envois')->where('prospect_id', $id)->orderByDesc('sent_at')->get(),
            'desinscrit' => $p->email && DB::table('prospects_desinscrits')->where('email', $p->email)->exists(),
        ]);
    }

    /** Valider un ou plusieurs prospects : ils entrent dans la file d'envoi. */
    public function valider(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        $n = DB::table('prospects')->whereIn('id', $ids)->where('statut', 'a_valider')->whereNotNull('email')->update(['statut' => 'valide', 'updated_at' => now()]);
        return back()->with('msg-success', "{$n} entreprise(s) validée(s) : elles recevront l'e-mail dans les prochains jours (" . config('prospection.par_jour') . ' par jour au plus).');
    }

    public function rejeter(Request $request, int $id)
    {
        DB::table('prospects')->where('id', $id)->update(['statut' => 'rejete', 'note' => mb_substr((string) $request->input('motif', 'Écarté par l\'équipe'), 0, 500), 'updated_at' => now()]);
        return back()->with('msg-success', 'Entreprise écartée : elle ne recevra aucun e-mail.');
    }

    /** Corriger le contact à la main (adresse trouvée autrement, ou erreur de la recherche). */
    public function contact(Request $request, int $id)
    {
        $d = $request->validate(['email' => 'nullable|email:rfc|max:190', 'site_web' => 'nullable|string|max:255', 'telephone' => 'nullable|string|max:60']);
        $email = $d['email'] ? strtolower(trim($d['email'])) : null;
        if ($email && DB::table('prospects_desinscrits')->where('email', $email)->exists()) {
            return back()->with('msg-error', 'Cette adresse s\'est désinscrite : elle ne peut plus recevoir de message.');
        }
        DB::table('prospects')->where('id', $id)->update(['email' => $email, 'site_web' => $d['site_web'] ?? null, 'telephone' => $d['telephone'] ?? null,
            'enrichissement' => $email ? 'trouve' : 'introuvable', 'confiance' => $email ? 'haute' : null, 'contact_source' => $email ? 'saisi par l\'équipe' : null,
            'statut' => DB::raw("case when statut in ('nouveau','a_valider') then '" . ($email ? 'a_valider' : 'nouveau') . "' else statut end"), 'updated_at' => now()]);
        return back()->with('msg-success', 'Contact enregistré.');
    }

    /** Relancer la recherche du contact d'une entreprise. */
    public function rechercher(int $id)
    {
        DB::table('prospects')->where('id', $id)->whereIn('statut', ['nouveau', 'a_valider'])->update(['enrichissement' => 'a_faire']);
        Artisan::call('prospection:enrichir', ['--id' => $id]);
        return back()->with('msg-success', 'Recherche terminée : ' . trim(Artisan::output()));
    }
}
