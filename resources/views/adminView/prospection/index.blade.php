@extends('layouts.admin')
@section('title', 'Prospection')
@section('content')
    @php($statuts = \App\Http\Controllers\ProspectionController::STATUTS)
    @php($natures = ['travaux', 'fournitures', 'services', 'prestations intellectuelles'])
    <div class="page-title"><h1>Prospection des entreprises</h1>
        <a class="btn {{ $nbDoublons ? 'btn-red' : 'btn-outline' }}" href="{{ route('admin.prospection.doublons') }}">Doublons possibles ({{ $nbDoublons }})</a></div>
    <p class="muted">Registre des entreprises : celles que vous ajoutez, et les titulaires de marchés publics recueillis chaque nuit sur le portail des marchés publics.
        Renseignez l'e-mail d'une entreprise puis envoyez-lui la présentation du Consultant ({{ config('prospection.par_jour') }} e-mails par jour au plus ;
        une adresse désinscrite ne reçoit plus rien).</p>
    <div class="kpis">
        <div class="kpi"><div class="v">{{ $kpi['aujourdhui'] }} / {{ config('prospection.par_jour') }}</div><div class="l">e-mails envoyés aujourd'hui</div></div>
        <div class="kpi"><div class="v">{{ $kpi['mois'] }}</div><div class="l">e-mails envoyés ce mois-ci</div></div>
        <div class="kpi"><div class="v">{{ $kpi['clics'] }}</div><div class="l">entreprises ont cliqué sur « Créer mon alerte »</div></div>
        <div class="kpi"><div class="v">{{ $kpi['inscrits'] }}</div><div class="l">devenues clientes</div></div>
    </div>

    @php($r = $resultats)
    @php($pct = fn ($n) => $r->envoyes ? round(100 * $n / $r->envoyes) . ' %' : '—')
    <div class="form-card" style="max-width:1200px;margin-bottom:18px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
            <h2 style="margin:0">Résultats des e-mails</h2>
            <form method="POST" action="{{ route('admin.prospection.suivi') }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Actualiser le suivi</button>
                <span class="muted small">{{ $r->suivi_le ? 'mis à jour ' . \Carbon\Carbon::parse($r->suivi_le)->diffForHumans() : 'jamais actualisé' }} · automatique toutes les 30 min</span></form>
        </div>
        <div class="kpis" style="margin-top:12px">
            <div class="kpi"><div class="v">{{ (int) $r->envoyes }}</div><div class="l">e-mails envoyés</div></div>
            <div class="kpi"><div class="v">{{ (int) $r->remis }}</div><div class="l">remis · {{ $pct($r->remis) }}</div></div>
            <div class="kpi"><div class="v">{{ (int) $r->ouverts }}</div><div class="l">ouverts · {{ $pct($r->ouverts) }} <span title="Indicatif : certaines messageries bloquent ou simulent l'ouverture">ⓘ</span></div></div>
            <div class="kpi"><div class="v">{{ (int) $r->cliques }}</div><div class="l">ont cliqué sur « Créer mon alerte » · {{ $pct($r->cliques) }}</div></div>
            <div class="kpi"><div class="v" style="color:#15803d">{{ (int) $r->clients }}</div><div class="l">devenus clients</div></div>
            <div class="kpi"><div class="v" style="{{ ($r->rejetes + $r->spams) ? 'color:var(--red-strong)' : '' }}">{{ (int) $r->rejetes + (int) $r->spams }}</div><div class="l">rejetés ou spam · {{ (int) $r->desinscrits }} désinscrit(s)</div></div>
        </div>
        @if ($envois->count())
            <details @if ($envois->count() <= 10) open @endif><summary class="small" style="cursor:pointer;margin-top:8px">Détail des {{ $envois->count() }} derniers e-mails</summary>
            <div class="table-wrap" style="margin-top:8px"><table class="table">
                <thead><tr><th>Envoyé</th><th>Entreprise</th><th>Remis</th><th>Ouvert</th><th>Clic sur « Créer mon alerte »</th><th>Résultat</th></tr></thead>
                <tbody>@foreach ($envois as $x)
                    @php($clic = ($x->pclic && $x->pclic >= $x->sent_at) ? $x->pclic : null)
                    <tr><td class="small">{{ \Carbon\Carbon::parse($x->sent_at)->translatedFormat('d M H:i') }}<div class="muted">{{ $x->type === 'premier' ? 'présentation' : 'rappel' }}</div></td>
                        <td class="small"><a href="{{ route('admin.prospection.voir', $x->prospect_id) }}">{{ $x->raison_sociale }}</a><div class="muted">{{ $x->email }}</div></td>
                        <td class="small">{!! $x->delivre_le ? '<span style="color:#15803d">✓</span> ' . \Carbon\Carbon::parse($x->delivre_le)->format('H:i') : ($x->rejet ? '<span style="color:var(--red-strong)">✗</span>' : '<span class="muted">…</span>') !!}</td>
                        <td class="small">{!! $x->ouvert_le ? '<span style="color:#15803d">✓</span> ' . \Carbon\Carbon::parse($x->ouvert_le)->translatedFormat('d M H:i') . ($x->ouvertures > 1 ? ' (×' . $x->ouvertures . ')' : '') : '<span class="muted">—</span>' !!}</td>
                        <td class="small">@if ($clic)<span style="color:#15803d;font-weight:bold">✓ a cliqué</span> {{ \Carbon\Carbon::parse($clic)->translatedFormat('d M H:i') }}{{ $x->clics_reels > 1 ? ' (×' . $x->clics_reels . ')' : '' }}<div class="muted">{{ $x->appareil }}</div>@else<span class="muted">pas de clic</span>@endif
                            @if ($x->clics_auto)<div class="muted" title="Antivirus, analyse de lien de la messagerie ou aperçu : ignorés">{{ $x->clics_auto }} passage(s) automatique(s) ignoré(s)</div>@endif</td>
                        <td class="small">@if ($x->pstatut === 'inscrit')<span class="badge badge-green">Client</span>@elseif ($x->pstatut === 'desinscrit')<span class="badge badge-red">Désinscrit</span>@elseif ($x->spam_le)<span class="badge badge-red">Signalé spam</span>@elseif ($x->rejet)<span class="badge badge-red" title="{{ $x->rejet }}">Rejeté</span>@elseif ($clic)<span class="badge badge-green">Intéressé</span>@else<span class="muted">en attente</span>@endif</td></tr>
                @endforeach</tbody>
            </table></div></details>
        @endif
    </div>

    <div class="form-card" style="max-width:980px;margin-bottom:18px">
        <h2 style="margin-top:0">Ajouter une entreprise</h2>
        <form method="POST" action="{{ route('admin.prospection.creer') }}" class="toolbar">@csrf
            <input class="input" name="raison_sociale" value="{{ old('raison_sociale') }}" placeholder="Nom de l'entreprise" required>
            <input class="input" name="email" type="email" value="{{ old('email') }}" placeholder="E-mail">
            <input class="input" name="telephone" value="{{ old('telephone') }}" placeholder="Téléphone">
            <select class="input" name="nature"><option value="">Secteur (facultatif)</option>@foreach ($natures as $n)<option value="{{ $n }}" @selected(old('nature') === $n)>{{ ucfirst($n) }}</option>@endforeach</select>
            <button class="btn btn-outline btn-sm" type="submit">Enregistrer</button>
            <button class="btn btn-red btn-sm" type="submit" name="envoyer" value="1">Enregistrer et envoyer l'e-mail</button>
        </form>
        <p class="small muted" style="margin:0">Si l'entreprise est déjà dans le registre, ses coordonnées sont mises à jour.</p>
    </div>

    <div class="toolbar">
        @foreach ($statuts as $k => $l)
            <a class="btn btn-sm {{ $statut === $k ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.prospection.index', ['statut' => $k]) }}">{{ $l }} ({{ (int) ($compte[$k] ?? 0) }})</a>
        @endforeach
    </div>
    <form class="toolbar" method="GET"><input type="hidden" name="statut" value="{{ $statut }}">
        <input class="input" name="q" value="{{ request('q') }}" placeholder="Entreprise ou e-mail"><button class="btn btn-primary btn-sm" type="submit">Chercher</button></form>

    <div class="table-wrap"><table class="table">
        <thead><tr><th>Entreprise</th><th>Contact</th><th>Dernier marché</th><th>État</th><th></th></tr></thead>
        <tbody>@forelse ($rows as $r)
            <tr>
                <td style="max-width:260px"><strong>{{ $r->raison_sociale }}</strong>
                    <div class="muted small">{{ $r->nature ? ucfirst($r->nature) . ' · ' : '' }}{{ $r->origine === 'equipe' ? 'ajoutée par l\'équipe' : $r->nb_marches . ' marché(s) sur le portail' }}</div></td>
                <td class="small">{{ $r->email ?: '—' }}<div class="muted">{{ $r->telephone }}</div></td>
                <td class="small" style="max-width:320px">{{ \Illuminate\Support\Str::limit((string) $r->dernier_objet, 100) ?: '—' }}<div class="muted">{{ $r->derniere_autorite }}</div></td>
                <td class="small">{{ $statuts[$r->statut] ?? $r->statut }}
                    @if ($r->premier_envoi_le)<div class="muted">envoyé le {{ \Carbon\Carbon::parse($r->relance_le ?? $r->premier_envoi_le)->translatedFormat('d M') }}</div>@endif
                    @if ($r->clic_le)<span class="badge badge-green">a cliqué</span>@endif</td>
                <td><div class="row-actions">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.prospection.voir', $r->id) }}">{{ $r->email ? 'Voir' : 'Renseigner' }}</a>
                    @if ($r->email && in_array($r->statut, ['pret', 'envoye'], true))
                        <form method="POST" action="{{ route('admin.prospection.envoyer', $r->id) }}">@csrf<button class="btn btn-red btn-sm" type="submit">{{ $r->premier_envoi_le ? 'Renvoyer' : 'Envoyer' }}</button></form>
                    @endif
                </div></td>
            </tr>
        @empty<tr><td colspan="5" class="empty">Rien dans cette liste.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $rows->links('includes.pagination') }}
@endsection
