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
    public function criteria()
    {
        return view('flow.criteria', [
            'domaines' => Type::where('useFor', 'activite')->orderBy('title')->get(),
            'marches' => Type::where('useFor', 'marche')->orderBy('title')->get(),
            'autorites' => Autorite::orderBy('name')->get(),
            'zones' => \App\Models\Localite::where('actif', true)->orderBy('ordre')->orderBy('nom')->get(),
            'sources' => Type::where('useFor', 'source')->orderBy('id')->get(),
            'draft' => session(self::S_ALERT, []),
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
        ]);
        $draft = [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'domaines' => array_values(array_map('intval', $data['domaines'] ?? [])),
            'marches' => array_values(array_map('intval', $data['marches'] ?? [])),
            'ac' => array_values(array_map('intval', $data['ac'] ?? [])),
            'zones' => array_values(array_map('intval', $data['zones'] ?? [])),
            'sources' => array_values(array_map('intval', $data['sources'] ?? [])),
            // Mots-clés : séparés par des virgules, nettoyés, 10 au plus.
            'mots_cles' => implode(', ', array_slice(array_values(array_unique(array_filter(array_map(fn ($w) => trim(preg_replace('/\s+/', ' ', $w)), explode(',', (string) ($data['mots_cles'] ?? ''))), fn ($w) => mb_strlen($w) >= 2))), 0, 10)),
        ];

        // Client connecté : l'alerte est enregistrée tout de suite ; il ne passe aux tarifs que s'il n'a pas d'abonnement.
        if (Auth::check()) {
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
        return view('flow.pricing', ['packs' => self::packs(), 'chosen' => session(self::S_PACK), 'step' => 2]);
    }

    public function choosePack(Request $request)
    {
        $data = $request->validate(['pack' => ['required', 'integer', Rule::in(self::packs()->pluck('id')->all())]]);
        session([self::S_PACK => (int) $data['pack']]);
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
        $pack = self::packs()->firstWhere('id', session(self::S_PACK)) ?? (self::packs()->count() === 1 ? self::packs()->first() : null);
        if (!$pack) {
            return redirect()->route('tarifs');
        }
        $user = Auth::user();
        return view('flow.payment', [
            'pack' => $pack, 'user' => $user, 'step' => 4,
            'alertes' => Alerte::where('idUser', $user->id)->count(),
            'active' => Subscription::active($user->id),
        ]);
    }

    public function pay(Request $request, PaymentService $payplus)
    {
        $data = $request->validate([
            'pack' => ['required', 'integer', Rule::in(self::packs()->pluck('id')->all())],
            'telephone' => ['required', 'regex:/^\+?[0-9 ]{8,16}$/'],
        ], ['telephone.regex' => 'Numéro Mobile Money invalide.']);
        $pack = Pack::findOrFail($data['pack']);
        $result = $payplus->initiateSubscriptionPayment(Auth::id(), (int) $pack->prix, $data['telephone'], $pack->id);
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
            'dateDebut' => now(),
            'stop' => false,
        ]);
    }

    private static function packs()
    {
        return Pack::where('payant', true)->where('prix', '>', 0)->orderBy('prix')->get();
    }

    /** Lien de confirmation de l'adresse e-mail (le compte reste utilisable pendant ce temps). */
    private static function sendVerification(User $user): void
    {
        rescue(function () use ($user) {
            $url = URL::temporarySignedRoute('email_verified', now()->addDays(2), ['email' => $user->email]);
            Mail::send('emails.mail', ['url' => $url, 'nom' => $user->nom ?: $user->nomSociete], function ($m) use ($user) {
                $m->subject('Confirmez votre adresse e-mail — Le Consultant')->to($user->email);
            });
        }, null, true);
    }
}
