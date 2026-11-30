<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Alerte;
use App\Models\Autorite;
use App\Models\Pack;
use App\Models\Type;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Parcours prospect imposé par le client (refonte, novembre 2026) :
 * 1. créer une alerte → 2. choisir sa formule → 3. créer son compte → 4. payer → connexion automatique → alertes.
 * Pas d'inscription gratuite ni d'essai. Les étapes déjà faites sont sautées (client connecté, abonnement en cours).
 */
class AlertFlowController extends Controller
{
    private const S_ALERT = 'flow.alerte';
    private const S_PACK = 'flow.pack';

    /** Étape 1 : critères de l'alerte. */
    /** Listes longues du formulaire d'alerte, groupées pour les listes à choix multiples avec recherche. */
    private function listes(): array
    {
        $localites = \App\Models\Localite::where('actif', true)->orderBy('ordre')->orderBy('nom')->get(['id', 'nom', 'type', 'parent_id']);
        $zones = [];
        foreach ($localites->where('type', 'departement') as $dep) {
            $zones[$dep->nom] = [$dep->id => "{$dep->nom} (tout le département)"]
                + $localites->where('parent_id', $dep->id)->sortBy('nom')->pluck('nom', 'id')->all();
        }
        $categories = DB::table('categories')->orderBy('ordre')->orderBy('title')->pluck('title', 'id');
        $autorites = [];
        foreach (Autorite::orderBy('name')->get(['id', 'name', 'abreviation', 'categ_id'])->groupBy('categ_id') as $cat => $liste) {
            $autorites[$categories[$cat] ?? 'Autres'] = $liste->mapWithKeys(fn ($a) => [$a->id => $a->name
                . ($a->abreviation && mb_strlen($a->abreviation) <= 12 && $a->abreviation !== $a->name ? " ({$a->abreviation})" : '')])->all();
        }
        uksort($autorites, fn ($x, $y) => array_search($x, $categories->values()->all()) <=> array_search($y, $categories->values()->all()));
        return [
            'domaines' => ['' => Type::where('useFor', 'activite')->orderBy('title')->pluck('title', 'id')->all()],
            'zones' => $zones,
            'procedures' => ['' => \App\Support\MarchesPublics::PROCEDURES],
            'ac' => $autorites,
            'sources' => ['' => Type::where('useFor', 'source')->orderBy('title')->pluck('title', 'id')->all()],
        ];
    }

    public function criteria()
    {
        return view('flow.criteria', [
            'domaines' => Type::where('useFor', 'activite')->orderBy('title')->get(),
            'marches' => Type::where('useFor', 'marche')->orderBy('title')->get(),
            'autorites' => Autorite::orderBy('name')->get(),
            'zones' => \App\Models\Localite::where('actif', true)->where('type', 'departement')->orderBy('ordre')->orderBy('nom')->get(),
            'listes' => $this->listes(),
            'sources' => Type::where('useFor', 'source')->orderBy('id')->get(),
            'draft' => session(self::S_ALERT, []),
            'natures' => \App\Support\MarchesPublics::NATURES,
            'procedures' => \App\Support\MarchesPublics::PROCEDURES,
            'portees' => \App\Support\MarchesPublics::PORTEES,
            'financements' => \App\Support\MarchesPublics::FINANCEMENTS,
            'step' => 1,
        ]);
    }

    public function saveCriteria(Request $request)
    {
        $data = $request->validate([
            'nom' => ['nullable', 'string', 'max:80'],
            'domaines' => ['nullable', 'array'], 'domaines.*' => ['integer', Rule::exists('types', 'id')->where('useFor', 'activite')],
            'marches' => ['nullable', 'array'], 'marches.*' => ['integer', Rule::exists('types', 'id')->where('useFor', 'marche')],
            'ac' => ['nullable', 'array'], 'ac.*' => ['integer', 'exists:autorites,id'],
            'zones' => ['nullable', 'array'], 'zones.*' => ['integer', 'exists:localites,id'],
            'sources' => ['nullable', 'array'], 'sources.*' => ['integer', Rule::exists('types', 'id')->where('useFor', 'source')],
            'mots_cles' => ['nullable', 'string', 'max:255'],
            'natures' => ['nullable', 'array'], 'natures.*' => [Rule::in(array_keys(\App\Support\MarchesPublics::NATURES))],
            'procedures' => ['nullable', 'array'], 'procedures.*' => [Rule::in(array_keys(\App\Support\MarchesPublics::PROCEDURES))],
            'portees' => ['nullable', 'array'], 'portees.*' => [Rule::in(array_keys(\App\Support\MarchesPublics::PORTEES))],
            'financements' => ['nullable', 'array'], 'financements.*' => [Rule::in(array_keys(\App\Support\MarchesPublics::FINANCEMENTS))],
            'montant_min' => ['nullable', 'integer', 'min:0'],
            'mpme_seulement' => ['nullable', 'boolean'],
        ]);
        $draft = [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'domaines' => array_values(array_map('intval', $data['domaines'] ?? [])),
            'marches' => array_values(array_map('intval', $data['marches'] ?? [])),
            'ac' => array_values(array_map('intval', $data['ac'] ?? [])),
            'zones' => array_values(array_map('intval', $data['zones'] ?? [])),
            'sources' => array_values(array_map('intval', $data['sources'] ?? [])),
            'natures' => array_values($data['natures'] ?? []),
            'procedures' => array_values($data['procedures'] ?? []),
            'portees' => array_values($data['portees'] ?? []),
            'financements' => array_values($data['financements'] ?? []),
            'montant_min' => !empty($data['montant_min']) ? (int) $data['montant_min'] : null,
            'mpme_seulement' => (bool) ($data['mpme_seulement'] ?? false),
            // Mots-clés : séparés par des virgules, nettoyés, 10 au plus.
            'mots_cles' => implode(', ', array_slice(array_values(array_unique(array_filter(array_map(fn ($w) => trim(preg_replace('/\s+/', ' ', $w)), explode(',', (string) ($data['mots_cles'] ?? ''))), fn ($w) => mb_strlen($w) >= 2))), 0, 10)),
        ];

        // Client connecté : l'alerte est enregistrée tout de suite ; il ne passe aux tarifs que s'il n'a pas d'abonnement.
        if (Auth::check()) {
            // Limite de la formule en cours (Normal : 3 alertes actives).
            $max = \App\Support\Tarifs::maxAlertes(Auth::id());
            if ($max !== null && Alerte::where('idUser', Auth::id())->where('stop', false)->count() >= $max) {
                return back()->withInput()->with('error', "Votre formule comprend {$max} alertes actives. Mettez une alerte en pause ou passez à l'Illimité depuis « Mon abonnement ».");
            }
            self::storeAlert((int) Auth::id(), $draft);
            session()->forget(self::S_ALERT);
            return Subscription::active(Auth::id())
                ? redirect()->route('mes-alertes')->with('success', 'Votre alerte est enregistrée.')
                : redirect()->route('tarifs')->with('success', 'Votre alerte est enregistrée. Choisissez votre formule pour l\'activer.');
        }
        session([self::S_ALERT => $draft]);
        return redirect()->route('tarifs');
    }

    /** Étape 2 : choix de la formule (formules payantes seulement). */
    public function pricing()
    {
        if (!Auth::check() && !session()->has(self::S_ALERT)) {
            return redirect()->route('alerte');
        }
        $choix = (array) session(self::S_PACK, []);
        return view('flow.pricing', ['packs' => self::packs(), 'durees' => \App\Support\Tarifs::durees(),
            'chosen' => $choix['pack'] ?? null, 'mois' => $choix['mois'] ?? 1, 'step' => 2]);
    }

    public function choosePack(Request $request)
    {
        $data = $request->validate([
            'pack' => ['required', 'integer', Rule::in(self::packs()->pluck('id')->all())],
            'mois' => ['required', 'integer', Rule::in(array_keys(\App\Support\Tarifs::durees()))],
        ]);
        session([self::S_PACK => ['pack' => (int) $data['pack'], 'mois' => (int) $data['mois']]]);
        return redirect()->route(Auth::check() ? 'flow.paiement' : 'flow.compte');
    }

    /** Étape 3 : création du compte (visiteurs seulement). */
    public function account()
    {
        if (Auth::check()) {
            return redirect()->route('flow.paiement');
        }
        if (!session()->has(self::S_ALERT)) {
            return redirect()->route('alerte');
        }
        if (!session()->has(self::S_PACK)) {
            return redirect()->route('tarifs');
        }
        return view('flow.account', ['type' => (int) request('type', 1) === 2 ? 2 : 1, 'step' => 3]);
    }

    public function createAccount(Request $request)
    {
        if (!session()->has(self::S_ALERT) || !session()->has(self::S_PACK)) {
            return redirect()->route('alerte');
        }
        $morale = (int) $request->input('typeActor') === 2;
        $data = $request->validate([
            'typeActor' => ['required', 'in:1,2'],
            'nom' => [$morale ? 'nullable' : 'required', 'string', 'max:255'],
            'prenoms' => [$morale ? 'nullable' : 'required', 'string', 'max:255'],
            'nomSociete' => [$morale ? 'required' : 'nullable', 'string', 'max:255'],
            'societeType' => [$morale ? 'required' : 'nullable', 'in:Societe,SARL,Etablissement,Autres'],
            'adresse' => ['required', 'string', 'max:255'],
            'telephone' => ['required', 'regex:/^\+?[0-9 ]{8,16}$/'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'regex:/[a-zA-Z]/', 'regex:/[0-9]/', 'confirmed'],
            'conditions' => ['accepted'],
        ], [
            'email.unique' => 'Un compte existe déjà avec cette adresse : connectez-vous pour continuer.',
            'password.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.',
            'conditions.accepted' => 'Vous devez accepter les conditions générales.',
            'telephone.regex' => 'Numéro de téléphone invalide.',
        ]);

        $user = User::create($morale ? [
            'typeActor' => 2, 'nomSociete' => $data['nomSociete'], 'typeSociete' => $data['societeType'],
            'adresseSociete' => $data['adresse'], 'telephoneSociete' => $data['telephone'],
            'telephone' => $data['telephone'], 'adresse' => $data['adresse'],
            'email' => $data['email'], 'password' => Hash::make($data['password']), 'situation' => 'Client',
        ] : [
            'typeActor' => 1, 'nom' => $data['nom'], 'prenoms' => $data['prenoms'], 'adresse' => $data['adresse'],
            'telephone' => $data['telephone'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'situation' => 'Client',
        ]);

        self::storeAlert((int) $user->id, session(self::S_ALERT));
        session()->forget(self::S_ALERT);
        Auth::login($user);
        $request->session()->regenerate();
        self::sendVerification($user);

        return redirect()->route('flow.paiement');
    }

    /** Étape 4 : récapitulatif et paiement. */
    public function payment()
    {
        $choix = (array) session(self::S_PACK, []);
        $pack = self::packs()->firstWhere('id', $choix['pack'] ?? 0);
        $mois = (int) ($choix['mois'] ?? 0);
        if (!$pack || !array_key_exists($mois, \App\Support\Tarifs::durees())) {
            return redirect()->route('tarifs');
        }
        $user = Auth::user();
        return view('flow.payment', [
            'pack' => $pack, 'user' => $user, 'step' => 4, 'mois' => $mois,
            'remise' => \App\Support\Tarifs::durees()[$mois], 'montant' => \App\Support\Tarifs::prix($pack, $mois),
            'alertes' => Alerte::where('idUser', $user->id)->count(),
            'active' => Subscription::active($user->id),
        ]);
    }

    public function pay(Request $request, PaymentService $payplus)
    {
        $data = $request->validate([
            'pack' => ['required', 'integer', Rule::in(self::packs()->pluck('id')->all())],
            'mois' => ['required', 'integer', Rule::in(array_keys(\App\Support\Tarifs::durees()))],
            'telephone' => ['required', 'regex:/^\+?[0-9 ]{8,16}$/'],
        ], ['telephone.regex' => 'Numéro Mobile Money invalide.']);
        $pack = Pack::findOrFail($data['pack']);
        // Montant toujours recalculé ici : jamais lu dans le formulaire.
        $montant = \App\Support\Tarifs::prix($pack, (int) $data['mois']);
        $result = $payplus->initiateSubscriptionPayment(Auth::id(), $montant, $data['telephone'], $pack->id, ['mois' => (int) $data['mois']]);
        if (!($result['success'] ?? false) || empty($result['redirect_url'])) {
            return back()->withInput()->with('error', 'Le paiement n\'a pas pu démarrer. Réessayez dans un instant.');
        }
        session()->forget(self::S_PACK);
        return redirect()->away($result['redirect_url']);
    }

    /** Enregistre une alerte (listes d'identifiants en JSON) et son résumé lisible. */
    public static function storeAlert(int $userId, array $draft): Alerte
    {
        $names = fn ($ids, $model, $col) => $ids ? $model::whereIn('id', $ids)->orderBy($col)->pluck($col)->all() : [];
        $parts = array_filter([
            ($d = $names($draft['domaines'] ?? [], Type::class, 'title')) ? 'Domaines : ' . implode(', ', $d) : null,
            ($m = $names($draft['marches'] ?? [], Type::class, 'title')) ? 'Marchés : ' . implode(', ', $m) : null,
            ($a = $names($draft['ac'] ?? [], Autorite::class, 'name')) ? 'Autorités : ' . implode(', ', $a) : null,
            ($z = $names($draft['zones'] ?? [], \App\Models\Localite::class, 'nom')) ? 'Zones : ' . implode(', ', $z) : null,
            ($so = $names($draft['sources'] ?? [], Type::class, 'title')) ? 'Sources : ' . implode(', ', $so) : null,
            ($draft['mots_cles'] ?? '') !== '' ? 'Mots-clés : ' . $draft['mots_cles'] : null,
            ($n = array_map(fn ($k) => \App\Support\MarchesPublics::NATURES[$k] ?? $k, $draft['natures'] ?? [])) ? 'Nature : ' . implode(', ', $n) : null,
            ($pr = array_map(fn ($k) => \App\Support\MarchesPublics::PROCEDURES[$k] ?? $k, $draft['procedures'] ?? [])) ? 'Procédures : ' . implode(', ', $pr) : null,
            ($po = array_map(fn ($k) => \App\Support\MarchesPublics::PORTEES[$k] ?? $k, $draft['portees'] ?? [])) ? 'Portée : ' . implode(', ', $po) : null,
            ($fi = array_map(fn ($k) => \App\Support\MarchesPublics::FINANCEMENTS[$k] ?? $k, $draft['financements'] ?? [])) ? 'Financement : ' . implode(', ', $fi) : null,
            !empty($draft['montant_min']) ? 'Montant ≥ ' . number_format((int) $draft['montant_min'], 0, ',', ' ') . ' F' : null,
            !empty($draft['mpme_seulement']) ? 'Réservés ou ouverts aux MPME' : null,
        ]);
        $summary = ($draft['nom'] ?? '') !== '' ? $draft['nom'] . ' — ' : '';
        return Alerte::create([
            'idUser' => $userId,
            'details' => mb_substr($summary . ($parts ? implode(' · ', $parts) : 'Tous les appels d\'offres'), 0, 255),
            'domaine_activity' => json_encode($draft['domaines'] ?? []),
            'marches' => json_encode($draft['marches'] ?? []),
            'ac' => json_encode($draft['ac'] ?? []),
            'localites' => json_encode($draft['zones'] ?? []),
            'sources' => json_encode($draft['sources'] ?? []),
            'mots_cles' => ($draft['mots_cles'] ?? '') !== '' ? $draft['mots_cles'] : null,
            'natures' => json_encode($draft['natures'] ?? []),
            'procedures' => json_encode($draft['procedures'] ?? []),
            'portees' => json_encode($draft['portees'] ?? []),
            'financements' => json_encode($draft['financements'] ?? []),
            'montant_min' => $draft['montant_min'] ?? null,
            'mpme_seulement' => (bool) ($draft['mpme_seulement'] ?? false),
            'dateDebut' => now(),
            'stop' => false,
        ]);
    }

    private static function packs()
    {
        return \App\Support\Tarifs::plans();
    }

    /** Lien de confirmation de l'adresse e-mail (le compte reste utilisable pendant ce temps). */
    private static function sendVerification(User $user): void
    {
        rescue(function () use ($user) {
            $url = URL::temporarySignedRoute('email_verified', now()->addDays(2), ['email' => $user->email]);
            $nom = $user->nomSociete ?: trim(($user->prenoms ?? '') . ' ' . ($user->nom ?? ''));
            Mail::send('emails.mail', ['url' => $url, 'nom' => $nom, 'validite' => '48 heures'], function ($m) use ($user) {
                $m->subject('Confirmez votre adresse e-mail — Le Consultant')->to($user->email);
            });
        }, null, true);
    }
}
