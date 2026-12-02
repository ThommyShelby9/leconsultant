@extends('layouts.admin')
@section('title', $p->raison_sociale)
@section('content')
    <div class="page-title"><h1>{{ $p->raison_sociale }}</h1><a class="btn btn-outline" href="{{ route('admin.prospection.index', ['statut' => $p->statut]) }}">← Prospection</a></div>
    <p class="muted">{{ \App\Http\Controllers\ProspectionController::STATUTS[$p->statut] ?? $p->statut }}{{ $p->nature ? ' · ' . ucfirst($p->nature) : '' }} · {{ $p->nb_marches }} marché(s) publié(s)
        @if ($desinscrit) · <strong style="color:var(--red-strong)">désinscrit : plus aucun message</strong>@endif</p>

    <div class="form-card" style="max-width:980px;margin-bottom:18px">
        <h2 style="margin-top:0">Contact</h2>
        @if ($p->note)<p class="small muted">Recherche : {{ $p->note }}@if ($p->contact_source) — <a href="{{ $p->contact_source }}" target="_blank" rel="noopener">source</a>@endif</p>@endif
        <form method="POST" action="{{ route('admin.prospection.contact', $p->id) }}" class="toolbar">@csrf
            <input class="input" name="email" type="email" value="{{ $p->email }}" placeholder="E-mail de l'entreprise">
            <input class="input" name="site_web" value="{{ $p->site_web }}" placeholder="Site web">
            <input class="input" name="telephone" value="{{ $p->telephone }}" placeholder="Téléphone">
            <button class="btn btn-primary btn-sm" type="submit">Enregistrer</button>
        </form>
        <div class="toolbar">
            @if ($p->statut === 'a_valider')
                <form method="POST" action="{{ route('admin.prospection.valider') }}">@csrf<input type="hidden" name="ids[]" value="{{ $p->id }}"><button class="btn btn-red btn-sm" type="submit">Valider pour l'envoi</button></form>
            @endif
            @if (in_array($p->statut, ['nouveau', 'a_valider'], true))
                <form method="POST" action="{{ route('admin.prospection.rechercher', $p->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Relancer la recherche du contact</button></form>
            @endif
            @if (!in_array($p->statut, ['rejete', 'inscrit', 'desinscrit'], true))
                <form method="POST" action="{{ route('admin.prospection.rejeter', $p->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Écarter</button></form>
            @endif
        </div>
    </div>

    <h2>Marchés publiés</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Date</th><th>Marché</th><th>Autorité</th><th>Source</th></tr></thead>
        <tbody>@foreach ($marches as $m)
            <tr><td class="small">{{ $m->date_marche ? \Carbon\Carbon::parse($m->date_marche)->translatedFormat('d M Y') : '—' }}</td>
                <td class="small" style="max-width:420px">{{ $m->objet ?: '—' }}<div class="muted">réf. {{ $m->reference }}@if ($m->url) · <a href="{{ $m->url }}" target="_blank" rel="noopener">avis</a>@endif</div></td>
                <td class="small">{{ $m->autorite ?: '—' }}</td>
                <td class="small">{{ $m->source === 'attribution' ? 'Attribution' : 'Titulaire' }}</td></tr>
        @endforeach</tbody>
    </table></div>

    <h2 style="margin-top:24px">E-mails</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Envoyé</th><th>Objet</th><th>État</th></tr></thead>
        <tbody>@forelse ($envois as $e)
            <tr><td class="small">{{ \Carbon\Carbon::parse($e->sent_at)->translatedFormat('d M Y H:i') }}</td><td class="small">{{ $e->sujet }} <span class="muted">({{ $e->email }})</span></td>
                <td class="small">@if ($e->statut === 'envoye')<span class="badge badge-green">Envoyé</span>@else<span class="badge badge-red">Échec</span> {{ $e->erreur }}@endif</td></tr>
        @empty<tr><td colspan="3" class="empty">Aucun e-mail envoyé.</td></tr>@endforelse</tbody>
    </table></div>
    @if ($p->clic_le)<p class="small">A cliqué sur « Créer mon alerte » le {{ \Carbon\Carbon::parse($p->clic_le)->translatedFormat('d M Y à H:i') }}.</p>@endif
@endsection
