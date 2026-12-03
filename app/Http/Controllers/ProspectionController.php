<?php

namespace App\Http\Controllers;

use App\Services\Prospection\Collecte;
use App\Services\Prospection\Envoi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prospection (02/12/2026) : l'équipe renseigne le nom, l'e-mail et le téléphone d'une entreprise (saisie, ou choisie
 * dans la liste des titulaires de marchés publics recueillie sur le portail) et lui envoie l'e-mail de présentation.
 */
class ProspectionController extends Controller
{
    public const STATUTS = ['tous' => 'Registre complet', 'pret' => 'À contacter', 'envoye' => 'Contactées', 'inscrit' => 'Devenues clientes',
        'nouveau' => 'Liste du portail (sans e-mail)', 'desinscrit' => 'Désinscrites', 'rejete' => 'Écartées'];

    public function index(Request $request, Envoi $envoi)
    {
        $envoi->conversions();
        $statut = array_key_exists((string) $request->statut, self::STATUTS) ? $request->statut : 'tous';
        $rows = DB::table('prospects')->when($statut !== 'tous', fn ($q) => $q->where('statut', $statut))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('raison_sociale', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%")))
            ->orderByDesc('updated_at')->paginate(30)->withQueryString();
        $compte = DB::table('prospects')->groupBy('statut')->selectRaw('statut, count(*) n')->pluck('n', 'statut');
        $compte['tous'] = $compte->sum();
        $kpi = [
            'aujourdhui' => $envoi->envoyesAujourdhui(),
            'mois' => DB::table('prospect_envois')->where('statut', 'envoye')->where('sent_at', '>=', now()->startOfMonth())->count(),
            'clics' => DB::table('prospects')->whereNotNull('clic_le')->count(),
            'inscrits' => (int) ($compte['inscrit'] ?? 0),
        ];
        $nbDoublons = count(app(\App\Services\Prospection\Doublons::class)->possibles());
        // Résultats des e-mails (suivi Brevo, 03/12/2026) : par e-mail envoyé.
        $e = DB::table('prospect_envois as e')->join('prospects as p', 'p.id', '=', 'e.prospect_id')->where('e.statut', 'envoye');
        $resultats = (clone $e)->selectRaw("count(*) envoyes, count(e.delivre_le) remis, count(e.ouvert_le) ouverts,
            sum(case when p.clic_le is not null and p.clic_le >= e.sent_at then 1 else 0 end) cliques,
            count(e.rejet) rejetes, count(e.spam_le) spams, count(distinct case when p.statut = 'inscrit' then p.id end) clients,
            count(distinct case when p.statut = 'desinscrit' then p.id end) desinscrits, max(e.suivi_le) suivi_le")->first();
        $envois = (clone $e)->orderByDesc('e.sent_at')->limit(30)->get(['e.*', 'p.raison_sociale', 'p.statut as pstatut', 'p.clic_le as pclic', 'p.clics_reels',
            DB::raw('(select count(*) from prospect_clics c where c.prospect_id = p.id and c.reel = 0) as clics_auto'),
            DB::raw('(select appareil from prospect_clics c where c.prospect_id = p.id and c.reel = 1 order by c.id limit 1) as appareil')]);
        return view('adminView.prospection.index', compact('rows', 'statut', 'compte', 'kpi', 'nbDoublons', 'resultats', 'envois'));
    }

    public function voir(int $id)
    {
        $p = DB::table('prospects')->where('id', $id)->first();
        abort_unless($p, 404);
        return view('adminView.prospection.voir', [
            'p' => $p,
            'marches' => DB::table('prospect_marches')->where('prospect_id', $id)->orderByDesc('date_marche')->get(),
            'envois' => DB::table('prospect_envois')->where('prospect_id', $id)->orderByDesc('sent_at')->get(),
            'clics' => DB::table('prospect_clics')->where('prospect_id', $id)->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    private const REGLES = ['raison_sociale' => 'required|string|max:255', 'email' => 'nullable|email:rfc|max:190', 'telephone' => 'nullable|string|max:60',
        'nature' => 'nullable|in:travaux,fournitures,services,prestations intellectuelles'];

    /** Ajouter une entreprise à la main ; « Ajouter et envoyer » part tout de suite. */
    public function creer(Request $request, Envoi $envoi)
    {
        $d = $request->validate(self::REGLES);
        $cle = Collecte::cle($d['raison_sociale']) ?: Str::upper($d['raison_sociale']);
        $email = !empty($d['email']) ? strtolower(trim($d['email'])) : null;
        $existe = DB::table('prospects')->where('cle', $cle)->first();
        if ($existe) {
            DB::table('prospects')->where('id', $existe->id)->update(array_filter(['email' => $email, 'telephone' => $d['telephone'] ?? null,
                'nature' => $d['nature'] ?? null, 'statut' => $email && $existe->statut === 'nouveau' ? 'pret' : null, 'updated_at' => now()]));
            $id = $existe->id;
        } else {
            $id = DB::table('prospects')->insertGetId(['raison_sociale' => trim($d['raison_sociale']), 'origine' => 'equipe', 'cle' => $cle,
                'nature' => $d['nature'] ?? null, 'email' => $email, 'telephone' => $d['telephone'] ?? null, 'statut' => $email ? 'pret' : 'nouveau',
                'token' => Str::random(40), 'created_at' => now(), 'updated_at' => now()]);
        }
        if ($request->boolean('envoyer')) {
            [$ok, $msg] = $envoi->envoyer(DB::table('prospects')->find($id));
            return redirect()->route('admin.prospection.voir', $id)->with($ok ? 'msg-success' : 'msg-error', $msg);
        }
        return redirect()->route('admin.prospection.voir', $id)->with('msg-success', $existe ? 'Entreprise déjà connue : contact mis à jour.' : 'Entreprise ajoutée.');
    }

    /** Modifier le nom, l'e-mail ou le téléphone. */
    public function contact(Request $request, int $id)
    {
        $d = $request->validate(self::REGLES);
        $p = DB::table('prospects')->find($id);
        abort_unless($p, 404);
        $email = !empty($d['email']) ? strtolower(trim($d['email'])) : null;
        $statut = in_array($p->statut, ['nouveau', 'pret'], true) ? ($email ? 'pret' : 'nouveau') : $p->statut;
        DB::table('prospects')->where('id', $id)->update(['raison_sociale' => trim($d['raison_sociale']), 'email' => $email,
            'telephone' => $d['telephone'] ?? null, 'nature' => $d['nature'] ?? $p->nature, 'statut' => $statut, 'updated_at' => now()]);
        return back()->with('msg-success', 'Entreprise enregistrée.');
    }

    public function envoyer(int $id, Envoi $envoi)
    {
        $p = DB::table('prospects')->find($id);
        abort_unless($p, 404);
        [$ok, $msg] = $envoi->envoyer($p);
        return back()->with($ok ? 'msg-success' : 'msg-error', $msg);
    }

    public function rejeter(int $id)
    {
        DB::table('prospects')->where('id', $id)->update(['statut' => 'rejete', 'updated_at' => now()]);
        return back()->with('msg-success', 'Entreprise écartée.');
    }

    // ── Doublons (03/12/2026) ──────────────────────────────────────────────────────────────────

    public function doublons(\App\Services\Prospection\Doublons $doublons)
    {
        return view('adminView.prospection.doublons', ['paires' => $doublons->possibles()]);
    }

    /** Fusionne $autre dans $garde (l'équipe choisit la fiche à garder). */
    public function fusionner(Request $request, \App\Services\Prospection\Doublons $doublons)
    {
        $d = $request->validate(['garde' => 'required|integer|exists:prospects,id', 'autre' => 'required|integer|exists:prospects,id|different:garde']);
        $doublons->fusionner((int) $d['garde'], (int) $d['autre']);
        return back()->with('msg-success', 'Fiches fusionnées : marchés, e-mails envoyés et coordonnées regroupés sur la fiche conservée.');
    }

    /** Deux entreprises aux noms proches mais différentes : plus proposées comme doublons. */
    public function distincts(Request $request)
    {
        $d = $request->validate(['a' => 'required|integer', 'b' => 'required|integer']);
        DB::table('prospects_distincts')->insertOrIgnore(['a_id' => min($d['a'], $d['b']), 'b_id' => max($d['a'], $d['b']), 'created_at' => now()]);
        return back()->with('msg-success', 'Noté : ce sont deux entreprises différentes.');
    }

    /** Actualiser tout de suite le suivi Brevo des e-mails. */
    public function suivi(\App\Services\Prospection\Suivi $suivi)
    {
        $st = $suivi->actualiser();
        return back()->with($st['erreurs'] ? 'msg-error' : 'msg-success', "Suivi actualisé : {$st['suivis']} e-mail(s)" . ($st['erreurs'] ? ", {$st['erreurs']} erreur(s) Brevo." : '.'));
    }
}
