@extends('layouts.admin')
@section('title', 'E-mails envoyés')
@section('content')
    @php($n = fn ($v) => number_format((int) $v, 0, ',', ' '))
    <div class="page-title"><h1>E-mails envoyés</h1></div>
    <p class="muted">Toutes les alertes d'offres et les relances d'abonnement envoyées aux clients, avec les offres de chaque e-mail.</p>
    <div class="kpis">
        <div class="kpi"><div class="v">{{ $n($jour->ok ?? 0) }}</div><div class="l">aujourd'hui · {{ $n($jour->offres ?? 0) }} offre(s)</div></div>
        <div class="kpi"><div class="v">{{ $n($semaine->ok ?? 0) }}</div><div class="l">7 derniers jours · {{ $n($semaine->offres ?? 0) }} offre(s)</div></div>
        <div class="kpi"><div class="v">{{ $n($mois->ok ?? 0) }}</div><div class="l">ce mois-ci · {{ $n($mois->offres ?? 0) }} offre(s)</div></div>
        <div class="kpi"><div class="v" style="{{ ($mois->ko ?? 0) ? 'color:var(--red-strong)' : '' }}">{{ $n($mois->ko ?? 0) }}</div><div class="l">échec(s) ce mois-ci</div></div>
    </div>
    <form class="toolbar" method="GET">
        <input class="input" name="q" value="{{ request('q') }}" placeholder="Client, e-mail ou objet">
        <select class="input" name="type"><option value="">Alertes et relances</option><option value="alerte" @selected(request('type') === 'alerte')>Alertes d'offres</option><option value="relance" @selected(request('type') === 'relance')>Relances d'abonnement</option></select>
        <select class="input" name="statut"><option value="">Tous les états</option><option value="envoye" @selected(request('statut') === 'envoye')>Envoyés</option><option value="echec" @selected(request('statut') === 'echec')>Échecs</option></select>
        <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
    </form>
    @include('adminView.mails._table', ['rows' => $rows, 'titres' => $titres, 'client' => true])
    {{ $rows->links('includes.pagination') }}
@endsection
