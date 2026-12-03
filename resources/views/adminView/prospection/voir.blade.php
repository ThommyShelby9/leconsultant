@extends('layouts.admin')
@section('title', $p->raison_sociale)
@section('content')
    @php($natures = ['travaux', 'fournitures', 'services', 'prestations intellectuelles'])
    <div class="page-title"><h1>{{ $p->raison_sociale }}</h1><a class="btn btn-outline" href="{{ route('admin.prospection.index') }}">← Prospection</a></div>
    <p class="muted">{{ \App\Http\Controllers\ProspectionController::STATUTS[$p->statut] ?? $p->statut }}
        · {{ $p->origine === 'equipe' ? 'ajoutée par l\'équipe' : $p->nb_marches . ' marché(s) publié(s) sur le portail' }}
        @if ($p->clic_le) · a cliqué sur « Créer mon alerte » le {{ \Carbon\Carbon::parse($p->clic_le)->translatedFormat('d M Y') }}@endif</p>

    <div class="form-card" style="max-width:980px;margin-bottom:18px">
        <form method="POST" action="{{ route('admin.prospection.contact', $p->id) }}" class="toolbar">@csrf
            <input class="input" name="raison_sociale" value="{{ $p->raison_sociale }}" placeholder="Nom de l'entreprise" required>
            <input class="input" name="email" type="email" value="{{ $p->email }}" placeholder="E-mail">
            <input class="input" name="telephone" value="{{ $p->telephone }}" placeholder="Téléphone">
            <select class="input" name="nature"><option value="">Secteur</option>@foreach ($natures as $n)<option value="{{ $n }}" @selected($p->nature === $n)>{{ ucfirst($n) }}</option>@endforeach</select>
            <button class="btn btn-primary btn-sm" type="submit">Enregistrer</button>
        </form>
        <div class="toolbar">
            @if ($p->email && in_array($p->statut, ['pret', 'envoye'], true))
                <form method="POST" action="{{ route('admin.prospection.envoyer', $p->id) }}">@csrf
                    <button class="btn btn-red btn-sm" type="submit">{{ $p->premier_envoi_le ? 'Renvoyer un rappel' : 'Envoyer l\'e-mail de présentation' }}</button></form>
            @endif
            @if (!in_array($p->statut, ['rejete', 'inscrit', 'desinscrit'], true))
                <form method="POST" action="{{ route('admin.prospection.rejeter', $p->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Écarter</button></form>
            @endif
        </div>
    </div>

    <h2>E-mails envoyés</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Envoyé</th><th>Objet</th><th>État</th></tr></thead>
        <tbody>@forelse ($envois as $e)
            <tr><td class="small">{{ \Carbon\Carbon::parse($e->sent_at)->translatedFormat('d M Y H:i') }}</td><td class="small">{{ $e->sujet }} <span class="muted">({{ $e->email }})</span></td>
                <td class="small">@if ($e->statut === 'envoye')<span class="badge badge-green">Envoyé</span>@else<span class="badge badge-red">Échec</span> {{ $e->erreur }}@endif</td></tr>
        @empty<tr><td colspan="3" class="empty">Aucun e-mail envoyé.</td></tr>@endforelse</tbody>
    </table></div>

    <h2 style="margin-top:24px">Clics sur « Créer mon alerte »</h2>
    <p class="muted small">Seuls les clics depuis un vrai navigateur comptent. Les passages d'antivirus, d'analyse de lien de la messagerie ou d'aperçu (WhatsApp, Facebook…) sont notés mais ignorés.</p>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Quand</th><th>Type</th><th>Appareil</th></tr></thead>
        <tbody>@forelse ($clics as $c)
            <tr><td class="small">{{ \Carbon\Carbon::parse($c->created_at)->translatedFormat('d M Y H:i:s') }}</td>
                <td class="small">@if ($c->reel)<span class="badge badge-green">Vrai clic</span>@else<span class="badge">Automatique</span> <span class="muted">{{ $c->motif }}</span>@endif</td>
                <td class="small">{{ $c->appareil ?: '—' }}</td></tr>
        @empty<tr><td colspan="3" class="empty">Aucun clic pour l'instant.</td></tr>@endforelse</tbody>
    </table></div>

    @if ($marches->count())
        <h2 style="margin-top:24px">Marchés publiés sur le portail</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Date</th><th>Marché</th><th>Autorité</th></tr></thead>
            <tbody>@foreach ($marches as $m)
                <tr><td class="small">{{ $m->date_marche ? \Carbon\Carbon::parse($m->date_marche)->translatedFormat('d M Y') : '—' }}</td>
                    <td class="small" style="max-width:460px">{{ $m->objet ?: '—' }}<div class="muted">réf. {{ $m->reference }}@if ($m->url) · <a href="{{ $m->url }}" target="_blank" rel="noopener">avis</a>@endif</div></td>
                    <td class="small">{{ $m->autorite ?: '—' }}</td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
@endsection
