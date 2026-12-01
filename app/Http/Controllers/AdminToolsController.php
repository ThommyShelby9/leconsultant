<?php

namespace App\Http\Controllers;

use App\Models\Localite;
use App\Models\Pack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Pages ajoutées par la refonte de l'administration (novembre 2026). */
class AdminToolsController extends Controller
{
    // ── Mon mot de passe (tout collaborateur) ──
    public function password()
    {
        return view('adminView.password');
    }

    public function savePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:10', 'regex:/[a-zA-Z]/', 'regex:/[0-9]/', 'confirmed'],
        ], ['password.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.']);
        $admin = Auth::guard('admin')->user();
        if (!Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);
        }
        $admin->forceFill(['password' => Hash::make($data['password'])])->save();
        return back()->with('msg-success', 'Votre mot de passe a été modifié.');
    }

    // ── Paiements (tous les droits) ──
    public function paiements(Request $request)
    {
        $rows = DB::table('payment_transactions')->leftJoin('users', 'users.id', '=', 'payment_transactions.user_id')
            ->when($request->status, fn ($q, $v) => $q->where('payment_transactions.status', $v))
            ->when($request->type, fn ($q, $v) => $q->where('payment_transactions.type', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('users.email', 'like', "%{$v}%")->orWhere('payment_transactions.reference', 'like', "%{$v}%")))
            ->orderByDesc('payment_transactions.created_at')
            ->select(['payment_transactions.*', 'users.email', 'users.nom', 'users.prenoms', 'users.nomSociete'])
            ->paginate(30)->withQueryString();
        $total = DB::table('payment_transactions')->where('status', 'COMPLETED')->where('completed_at', '>=', now()->startOfMonth())->sum('amount');
        return view('adminView.paiements.index', ['rows' => $rows, 'totalMois' => $total]);
    }

    // ── Historique des e-mails envoyés aux clients : alertes d'offres et relances (01/12/2026) ──
    public function mails(Request $request)
    {
        $q = DB::table('mail_journal')->leftJoin('users', 'users.id', '=', 'mail_journal.user_id')
            ->when($request->type, fn ($q, $v) => $q->where('mail_journal.type', $v))
            ->when($request->statut, fn ($q, $v) => $q->where('mail_journal.statut', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('mail_journal.email', 'like', "%{$v}%")->orWhere('mail_journal.sujet', 'like', "%{$v}%")
                ->orWhere('users.nomSociete', 'like', "%{$v}%")->orWhere('users.nom', 'like', "%{$v}%")->orWhere('users.prenoms', 'like', "%{$v}%")));
        $rows = (clone $q)->orderByDesc('mail_journal.sent_at')->orderByDesc('mail_journal.id')
            ->select(['mail_journal.*', 'users.nom', 'users.prenoms', 'users.nomSociete', 'users.typeActor'])->paginate(30)->withQueryString();
        $k = fn ($from) => DB::table('mail_journal')->where('sent_at', '>=', $from)->selectRaw("sum(statut = 'envoye') ok, sum(statut = 'echec') ko, sum(case when statut = 'envoye' then nb_offres else 0 end) offres")->first();
        return view('adminView.mails.index', ['rows' => $rows, 'titres' => self::titres($rows), 'jour' => $k(now()->startOfDay()), 'semaine' => $k(now()->subDays(6)->startOfDay()), 'mois' => $k(now()->startOfMonth())]);
    }

    /** Titres des offres citées dans une page du journal des e-mails. */
    private static function titres($rows): array
    {
        $ids = collect($rows->items())->flatMap(fn ($r) => json_decode((string) $r->offre_ids, true) ?: [])->unique()->values();
        return $ids->isEmpty() ? [] : DB::table('offres')->whereIn('id', $ids)->pluck('titre', 'id')->all();
    }

    // ── Fiche d'un client : identité, abonnements, paiements, alertes et offres reçues (01/12/2026) ──
    public function client($id, \App\Services\Alertes\AlertMatcher $matcher)
    {
        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);
        $abonnements = DB::table('abonnements')->leftJoin('packs', 'packs.id', '=', 'abonnements.typePack')->where('abonnements.idUser', $id)
            ->orderByDesc('abonnements.dateDebut')->get(['abonnements.*', 'packs.titre as pack', 'packs.max_alertes']);
        $paiements = DB::table('payment_transactions')->leftJoin('users', 'users.id', '=', 'payment_transactions.user_id')
            ->where('payment_transactions.user_id', $id)->orderByDesc('payment_transactions.created_at')
            ->select(['payment_transactions.*', 'users.email', 'users.nom', 'users.prenoms', 'users.nomSociete'])->paginate(10, ['*'], 'p');
        $alertes = DB::table('alertes')->where('idUser', $id)->orderByDesc('id')->get();
        $envoisParAlerte = DB::table('alerte_envois')->where('user_id', $id)->groupBy('alerte_id')
            ->selectRaw('alerte_id, count(*) n, max(sent_at) dernier')->get()->keyBy('alerte_id');

        // Offres ouvertes qui correspondent aujourd'hui à chaque alerte (même moteur que l'envoi).
        $offres = DB::table('offres')->where('isPub', 1)->where('dateExpiration', '>=', now()->toDateString())->get();
        $marches = DB::table('offre_type')->whereIn('offre_id', $offres->pluck('id'))->get(['offre_id', 'type_id'])
            ->groupBy('offre_id')->map(fn ($g) => $g->pluck('type_id')->all());
        $ouvertes = $alertes->mapWithKeys(fn ($a) => [$a->id => $offres->filter(fn ($o) => $matcher->matches($o, $marches[$o->id] ?? [], $a))->count()]);

        $envois = DB::table('alerte_envois')->join('offres', 'offres.id', '=', 'alerte_envois.offre_id')->where('alerte_envois.user_id', $id)
            ->orderByDesc('alerte_envois.sent_at')->limit(30)
            ->get(['alerte_envois.sent_at', 'alerte_envois.alerte_id', 'offres.id as offre_id', 'offres.titre', 'offres.dateExpiration']);
        $relances = DB::table('relances_abonnement')->where('user_id', $id)->orderBy('numero')->get();
        $mails = DB::table('mail_journal')->where('user_id', $id)->orderByDesc('sent_at')->orderByDesc('id')->paginate(15, ['*'], 'm');

        return view('adminView.clients.show', [
            'u' => $user, 'abonnements' => $abonnements, 'paiements' => $paiements, 'alertes' => $alertes, 'envoisParAlerte' => $envoisParAlerte,
            'ouvertes' => $ouvertes, 'envois' => $envois, 'relances' => $relances, 'mails' => $mails, 'titres' => self::titres($mails),
            'courant' => \App\Support\Tarifs::courant((int) $id), 'fin' => \App\Support\Tarifs::finAbonnement((int) $id),
            'totalEnvois' => (int) DB::table('alerte_envois')->where('user_id', $id)->count(),
        ]);
    }

    // ── Clients : activation / désactivation (tous les droits) ──
    public function toggleClient($id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);
        $actif = (int) $user->isActif === 1 ? 0 : 1;
        DB::table('users')->where('id', $id)->update(['isActif' => $actif, 'updated_at' => now()]);
        return back()->with('msg-success', $actif ? 'Client réactivé.' : 'Client désactivé : il ne peut plus se connecter ni recevoir d\'alertes.');
    }

    // ── Zones (rédacteur) ──
    public function zones()
    {
        return view('adminView.zones.index', ['zones' => Localite::orderBy('ordre')->orderBy('nom')->get()]);
    }

    public function saveZone(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:localites,id'],
            'nom' => ['required', 'string', 'max:120', Rule::unique('localites', 'nom')->ignore($request->id)],
            'type' => ['required', 'in:departement,commune'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ]);
        Localite::updateOrCreate(['id' => $data['id'] ?? null], ['nom' => $data['nom'], 'type' => $data['type'], 'ordre' => $data['ordre'] ?? 0]);
        return redirect()->route('admin.zone.list')->with('msg-success', 'Zone enregistrée.');
    }

    public function toggleZone($id)
    {
        $z = Localite::findOrFail($id);
        $z->update(['actif' => !$z->actif]);
        return back()->with('msg-success', $z->actif ? 'Zone réactivée.' : 'Zone masquée (les offres et alertes existantes la conservent).');
    }

    // ── Formules et durées (tous les droits) ──
    public function savePack(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:packs,id'],
            'titre' => ['required', 'string', 'max:40'],
            'prix' => ['required', 'integer', 'min:100'],
            'max_alertes' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'payant' => ['nullable', 'boolean'],
        ]);
        Pack::updateOrCreate(['id' => $data['id'] ?? null], [
            'titre' => $data['titre'], 'prix' => $data['prix'], 'max_alertes' => $data['max_alertes'] ?? null,
            'payant' => (bool) ($data['payant'] ?? false), 'nombre' => 1, 'modalite' => 'Mois',
        ]);
        return redirect()->route('admin.pack.list')->with('msg-success', 'Formule enregistrée.');
    }

    public function saveDurees(Request $request)
    {
        $data = $request->validate([
            'durees' => ['required', 'array'],
            'durees.*.remise' => ['required', 'integer', 'min:0', 'max:90'],
            'durees.*.actif' => ['nullable', 'boolean'],
        ]);
        foreach ($data['durees'] as $mois => $d) {
            DB::table('pack_durees')->where('mois', (int) $mois)->update(['remise' => (int) $d['remise'], 'actif' => (bool) ($d['actif'] ?? false), 'updated_at' => now()]);
        }
        DB::table('pack_durees')->where('mois', 1)->update(['actif' => true]); // 1 mois toujours proposé
        return redirect()->route('admin.pack.list')->with('msg-success', 'Durées et remises enregistrées.');
    }
}
