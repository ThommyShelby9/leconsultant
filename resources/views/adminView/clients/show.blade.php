@extends('layouts.admin')
@section('title', 'Client')
@section('content')
    @php
        $nom = $u->typeActor == 2 ? ($u->nomSociete ?: 'Entreprise') : (trim($u->prenoms . ' ' . $u->nom) ?: $u->email);
        $d = fn ($v, $f = 'd M Y') => $v ? \Carbon\Carbon::parse($v)->translatedFormat($f) : '—';
        $actives = $alertes->where('stop', false)->count();
        $abonne = (bool) $courant;
    @endphp
    <div class="page-title">
        <h1>{{ $nom }}</h1>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn btn-outline" href="{{ route('admin.client.list') }}">‹ Clients</a>
            <form method="POST" action="{{ route('admin.client.toggle', $u->id) }}" data-confirm="{{ (int) $u->isActif === 1 ? 'Désactiver ce client ? Il ne pourra plus se connecter ni recevoir d\'alertes.' : 'Réactiver ce client ?' }}">@csrf
                <button class="btn {{ (int) $u->isActif === 1 ? 'btn-outline' : 'btn-primary' }}" style="{{ (int) $u->isActif === 1 ? 'color:var(--red-strong)' : '' }}">{{ (int) $u->isActif === 1 ? 'Désactiver' : 'Réactiver' }}</button></form>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="v">{{ $abonne ? 'Abonné' : 'Gratuit' }}</div><div class="l">{{ $abonne ? ($courant->titre ?? 'Formule') . ' · jusqu\'au ' . $d($fin) : 'aucun abonnement en cours' }}</div></div>
        <div class="kpi"><div class="v">{{ $actives }} / {{ $alertes->count() }}</div><div class="l">alerte(s) active(s){{ $courant && $courant->max_alertes ? ' · ' . $courant->max_alertes . ' max.' : '' }}</div></div>
        <div class="kpi"><div class="v">{{ number_format($totalEnvois, 0, ',', ' ') }}</div><div class="l">offre(s) reçue(s) par alerte</div></div>
        <div class="kpi"><div class="v">{{ $relances->count() }}</div><div class="l">relance(s) d'abonnement{{ $u->relances_stop_at ? ' · désinscrit' : '' }}</div></div>
    </div>

    <div class="form-card" style="max-width:980px">
        <h2 style="font-size:1.1rem">Identité</h2>
        <dl class="summary" style="margin-top:10px">
            <dt>Type</dt><dd>{{ $u->typeActor == 2 ? ($u->typeSociete ?: 'Entreprise') : 'Particulier' }}</dd>
            @if ($u->typeActor == 2)<dt>Contact</dt><dd>{{ trim($u->prenoms . ' ' . $u->nom) ?: '—' }}</dd>@endif
            <dt>E-mail</dt><dd><a href="mailto:{{ $u->email }}">{{ $u->email }}</a> · {{ $u->email_verified_at ? 'confirmé le ' . $d($u->email_verified_at) : 'non confirmé' }}</dd>
            <dt>Téléphone</dt><dd>{{ ($u->typeActor == 2 ? $u->telephoneSociete : null) ?: ($u->telephone ?: '—') }}</dd>
            <dt>Adresse</dt><dd>{{ ($u->typeActor == 2 ? $u->adresseSociete : null) ?: ($u->adresse ?: '—') }}</dd>
            <dt>Inscription</dt><dd>{{ $d($u->created_at, 'd F Y à H:i') }}</dd>
            <dt>Compte</dt><dd>@if ((int) $u->isActif === 1)<span class="badge badge-green">Actif</span>@else<span class="badge badge-red">Désactivé</span>@endif</dd>
        </dl>
    </div>

    <h2 style="font-size:1.1rem;margin-top:24px">Alertes</h2>
    @if (!$abonne && $alertes->isNotEmpty())<div class="notice notice-warning" style="margin-bottom:10px">Sans abonnement en cours, ces alertes sont enregistrées mais aucune offre n'est envoyée.</div>@endif
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Critères</th><th>État</th><th>Créée</th><th>Offres reçues</th><th>Ouvertes aujourd'hui</th></tr></thead>
        <tbody>@forelse ($alertes as $a)
            @php($e = $envoisParAlerte[$a->id] ?? null)
            <tr>
                <td style="max-width:460px">{{ $a->details ?: '—' }}@if ($a->mots_cles)<div class="muted small">Mots-clés : {{ $a->mots_cles }}</div>@endif</td>
                <td>@if ($a->stop)<span class="badge badge-gray">En pause</span>@elseif ($abonne)<span class="badge badge-green">Active</span>@else<span class="badge badge-amber">En attente d'abonnement</span>@endif</td>
                <td class="small">{{ $d($a->dateDebut ?? $a->created_at) }}</td>
                <td class="small">{{ (int) ($e->n ?? 0) }}@if ($e)<div class="muted">dernière le {{ $d($e->dernier, 'd M H:i') }}</div>@endif</td>
                <td class="small">{{ (int) ($ouvertes[$a->id] ?? 0) }} offre(s)<div class="muted">qui correspondent</div></td>
            </tr>
        @empty<tr><td colspan="5" class="empty">Aucune alerte créée.</td></tr>@endforelse</tbody>
    </table></div>

    <h2 style="font-size:1.1rem;margin-top:24px">E-mails envoyés <span class="muted small" style="font-weight:400">({{ $mails->total() }})</span></h2>
    @include('adminView.mails._table', ['rows' => $mails, 'titres' => $titres, 'client' => false])
    {{ $mails->links('includes.pagination') }}

    <h2 style="font-size:1.1rem;margin-top:24px">Dernières offres reçues</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Offre</th><th>Envoyée</th><th>Clôture</th></tr></thead>
        <tbody>@forelse ($envois as $o)
            <tr>
                <td style="max-width:560px"><a href="{{ route('admin.offre.see', $o->offre_id) }}">{{ \Illuminate\Support\Str::limit($o->titre, 130) }}</a></td>
                <td class="small">{{ $d($o->sent_at, 'd M Y H:i') }}</td>
                <td class="small">{{ $d($o->dateExpiration) }}</td>
            </tr>
        @empty<tr><td colspan="3" class="empty">Aucune offre envoyée à ce client pour l'instant.</td></tr>@endforelse</tbody>
    </table></div>

    <h2 style="font-size:1.1rem;margin-top:24px">Abonnements</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Formule</th><th>Période</th><th>Montant</th><th>État</th></tr></thead>
        <tbody>@forelse ($abonnements as $ab)
            @php($enCours = !$ab->stop && \Carbon\Carbon::parse($ab->dateFin)->gte(now()) && \Carbon\Carbon::parse($ab->dateDebut)->lte(now()))
            <tr>
                <td>{{ $ab->pack ?: 'Formule #' . $ab->typePack }}@if ($ab->modeEssaie)<div class="muted small">essai</div>@endif</td>
                <td class="small">{{ $d($ab->dateDebut) }} → {{ $d($ab->dateFin) }}@if ($ab->mois)<div class="muted">{{ $ab->mois }} mois</div>@endif</td>
                <td class="small">{{ $ab->montant !== null ? number_format((float) $ab->montant, 0, ',', ' ') . ' F' : '—' }}</td>
                <td>@if ($ab->stop)<span class="badge badge-gray">Arrêté</span>@elseif ($enCours)<span class="badge badge-green">En cours</span>@elseif (\Carbon\Carbon::parse($ab->dateDebut)->gt(now()))<span class="badge badge-amber">À venir</span>@else<span class="badge badge-gray">Terminé</span>@endif</td>
            </tr>
        @empty<tr><td colspan="4" class="empty">Aucun abonnement.</td></tr>@endforelse</tbody>
    </table></div>

    <h2 style="font-size:1.1rem;margin-top:24px">Paiements</h2>
    @include('adminView.paiements._table', ['rows' => $paiements])
    {{ $paiements->links('includes.pagination') }}

    @if ($relances->isNotEmpty())
        <h2 style="font-size:1.1rem;margin-top:24px">Relances d'abonnement</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Relance</th><th>Envoyée</th><th>Offres montrées</th></tr></thead>
            <tbody>@foreach ($relances as $r)
                <tr><td>n° {{ $r->numero }}</td><td class="small">{{ $d($r->sent_at, 'd M Y H:i') }}</td><td class="small">{{ $r->nb_offres }}</td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
@endsection
