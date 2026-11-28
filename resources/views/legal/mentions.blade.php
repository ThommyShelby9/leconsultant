@extends('legal.layout', ['titre' => 'Mentions légales'])

@section('legal')
    @php($e = config('legal.editeur'))
    @php($h = config('legal.hebergeur'))
    <h2>Éditeur du site</h2>
    <p>Le site <strong>{{ config('legal.site') }}</strong> (« Le Consultant ») est édité par <strong>{{ $e['nom'] }}</strong>{{ $e['forme'] ? ', ' . $e['forme'] : '' }}{{ $e['capital'] ? ' au capital de ' . $e['capital'] : '' }}.</p>
    <ul>
        @if ($e['rccm'])<li>RCCM : {{ $e['rccm'] }}</li>@endif
        @if ($e['ifu'])<li>IFU : {{ $e['ifu'] }}</li>@endif
        @if ($e['adresse'])<li>Siège : {{ $e['adresse'] }}</li>@endif
        @if ($e['email'])<li>E-mail : <a href="mailto:{{ $e['email'] }}">{{ $e['email'] }}</a></li>@endif
        @if ($e['telephone'])<li>Téléphone : {{ $e['telephone'] }}</li>@endif
        @if ($e['directeur_publication'])<li>Directeur de la publication : {{ $e['directeur_publication'] }}</li>@endif
    </ul>

    <h2>Hébergement</h2>
    @if ($h['nom'])
        <p>Le site est hébergé par <strong>{{ $h['nom'] }}</strong>{{ $h['adresse'] ? ', ' . $h['adresse'] : '' }}{{ $h['site'] ? ' — ' . $h['site'] : '' }}.</p>
    @else
        <p>Les coordonnées de l'hébergeur sont communiquées sur simple demande à l'adresse de l'éditeur.</p>
    @endif

    <h2>Nature du service</h2>
    <p>Le Consultant est un service de veille des marchés publics : il recense les avis d'appels d'offres, de demandes de cotation, de demandes de
        renseignements et de prix, d'avis à manifestation d'intérêt et de demandes de propositions publiés au Bénin et dans la sous-région, et les
        envoie par e-mail aux abonnés selon les critères qu'ils ont choisis.</p>
    <p>Les avis proviennent de sources publiques (portail national des marchés publics, sites des autorités contractantes, presse, journal des
        marchés publics). Chaque avis est relu par notre équipe avant publication. Seuls l'avis et le dossier d'appel d'offres officiels, publiés par
        l'autorité contractante, font foi : vérifiez-y les dates, heures et conditions avant de soumissionner.</p>

    <h2>Propriété intellectuelle</h2>
    <p>La présentation du site, ses textes, son logo et sa base de données sont la propriété de {{ $e['nom'] }}. Toute reproduction ou extraction
        systématique, notamment par des moyens automatisés, est interdite sans autorisation écrite. Les avis publiés par les autorités contractantes
        restent des documents publics.</p>

    <h2>Données personnelles</h2>
    <p>Le traitement de vos données est décrit dans notre <a href="{{ route('legal.confidentialite') }}">politique de confidentialité</a>.</p>

    <h2>Contact</h2>
    <p>Pour toute question : <a href="mailto:{{ $e['email'] }}">{{ $e['email'] }}</a>.</p>
@endsection
