@extends('legal.layout', ['titre' => 'Conditions générales de vente'])

@section('legal')
    @php($e = config('legal.editeur'))
    @php($plans = \App\Support\Tarifs::plans())
    @php($durees = \App\Support\Tarifs::durees())
    @php($f = fn ($n) => number_format($n, 0, ',', ' ') . ' F CFA')
    <p>Les présentes conditions régissent l'abonnement au service Le Consultant, édité par {{ $e['nom'] }} (l'« éditeur »), souscrit sur
        {{ config('legal.site') }} par toute personne physique ou morale (l'« abonné »). Créer un compte et payer un abonnement vaut acceptation de ces conditions.</p>

    <h2>1. Le service</h2>
    <p>L'abonnement donne accès à la liste des avis publiés sur le site et à l'envoi par e-mail des avis correspondant aux alertes de l'abonné
        (mots-clés, secteurs, nature du marché, procédure, autorités contractantes, zones, sources, montant). Les avis sont envoyés dans les minutes
        qui suivent leur publication sur le site, une seule fois par avis.</p>
    <p>L'éditeur recense les avis avec soin à partir de sources publiques, sans pouvoir garantir l'exhaustivité de la veille. Seuls l'avis et le
        dossier officiels de l'autorité contractante font foi ; l'abonné reste seul responsable de la vérification des dates, heures et conditions
        de soumission.</p>

    <h2>2. Formules et prix</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Formule</th><th>Alertes</th>@foreach ($durees as $mois => $remise)<th>{{ $mois }} mois{{ $remise ? " (−{$remise} %)" : '' }}</th>@endforeach</tr></thead>
        <tbody>@foreach ($plans as $p)
            <tr><td><strong>{{ $p->titre }}</strong></td><td>{{ $p->max_alertes ? $p->max_alertes . ' alertes' : 'Illimitées' }}</td>
                @foreach ($durees as $mois => $remise)<td>{{ $f(\App\Support\Tarifs::prix($p, $mois)) }}</td>@endforeach</tr>
        @endforeach</tbody>
    </table></div>
    <p>Les prix sont indiqués en francs CFA (XOF). Le prix payé est celui affiché au moment de la commande ; l'éditeur peut modifier ses tarifs
        pour l'avenir, sans effet sur les abonnements en cours.</p>

    <h2>3. Commande et paiement</h2>
    <p>L'abonné choisit sa formule et sa durée, crée son compte puis paie en ligne par l'intermédiaire de PayPlus (mobile money ou carte bancaire).
        L'abonnement est activé dès la confirmation du paiement par PayPlus. Aucune donnée de carte ou de compte mobile money n'est conservée par l'éditeur.</p>

    <h2>4. Durée, renouvellement et fin</h2>
    <p>L'abonnement court pour la durée choisie à compter de son activation, ou de la fin de l'abonnement en cours s'il est payé par anticipation.
        <strong>Il n'est pas reconduit automatiquement</strong> : un rappel s'affiche dans l'espace abonné dix jours avant l'échéance, et sans
        renouvellement l'envoi des alertes s'arrête à la date de fin. Les alertes enregistrées sont conservées et reprennent au renouvellement.</p>

    <h2>5. Passage à la formule supérieure</h2>
    <p>Pendant un abonnement Normal, l'abonné peut passer à la formule Illimitée en ne payant que la différence de prix, calculée au prorata des
        jours restants et en tenant compte de la remise de la durée initialement choisie. La date de fin reste inchangée.</p>

    <h2>6. Rétractation et remboursement</h2>
    <p>Le service est fourni dès l'activation, à la demande de l'abonné : celui-ci reconnaît que son exécution commence immédiatement. Un abonnement
        payé n'est pas remboursable, sauf impossibilité durable de fournir le service imputable à l'éditeur ; dans ce cas, la part correspondant à
        la période non servie est remboursée.</p>

    <h2>7. Obligations de l'abonné</h2>
    <p>L'abonné fournit des informations exactes, garde ses identifiants confidentiels et utilise le service pour ses besoins propres. La revente,
        la rediffusion systématique des avis ou l'extraction automatisée du contenu sont interdites et peuvent entraîner la suspension du compte,
        sans remboursement, après mise en demeure restée sans effet.</p>

    <h2>8. Responsabilité</h2>
    <p>L'éditeur est tenu d'une obligation de moyens. Il ne répond ni d'un avis non recensé ou recensé avec retard, ni d'une erreur de reprise
        corrigée par le document officiel, ni de l'issue d'une procédure de passation, ni d'une indisponibilité due à un tiers (opérateur,
        hébergeur, messagerie de l'abonné, filtre anti-spam).</p>

    <h2>9. Données personnelles</h2>
    <p>Voir la <a href="{{ route('legal.confidentialite') }}">politique de confidentialité</a>.</p>

    <h2>10. Droit applicable et litiges</h2>
    <p>Les présentes conditions sont soumises au droit béninois. En cas de différend, l'abonné peut écrire à
        <a href="mailto:{{ $e['email'] }}">{{ $e['email'] }}</a> pour rechercher une solution amiable ; à défaut, les juridictions de
        {{ config('legal.juridiction') }} sont compétentes.</p>
@endsection
