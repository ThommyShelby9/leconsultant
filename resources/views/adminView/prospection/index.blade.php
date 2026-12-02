@extends('layouts.admin')
@section('title', 'Prospection')
@section('content')
    @php($n = fn ($v) => number_format((int) $v, 0, ',', ' '))
    @php($statuts = \App\Http\Controllers\ProspectionController::STATUTS)
    <div class="page-title"><h1>Prospection des entreprises</h1></div>
    <p class="muted">Entreprises titulaires et attributaires de marchés publics (portail national), recueillies chaque nuit. Leur contact professionnel est
        recherché sur le web chaque matin ; vous validez les contacts, puis {{ config('prospection.par_jour') }} e-mails au plus partent chaque jour entre 8 h et 17 h
        (une relance au plus après {{ config('prospection.relance_jours') }} jours, jamais après une désinscription).
        Contacts cherchés via Brave Search puis le site de chaque entreprise, sans IA@if (!$kpi['cle']) — <strong style="color:var(--red-strong)">clé Brave Search non configurée : aucune recherche</strong>@endif.
        Validation : <strong>{{ config('prospection.validation') === 'auto' ? 'automatique (confiance haute)' : 'manuelle' }}</strong>.</p>
    <div class="kpis">
        <div class="kpi"><div class="v">{{ $n($kpi['entreprises']) }}</div><div class="l">entreprises recueillies · {{ $n($kpi['a_chercher']) }} contact(s) à chercher</div></div>
        <div class="kpi"><div class="v">{{ $n($kpi['trouves']) }}</div><div class="l">contacts trouvés · {{ $n($kpi['recherches_mois']) }} recherche(s) ce mois-ci</div></div>
        <div class="kpi"><div class="v">{{ $n($kpi['envoyes_mois']) }}</div><div class="l">e-mails envoyés ce mois-ci · {{ $n($kpi['clics']) }} clic(s)</div></div>
        <div class="kpi"><div class="v" style="color:var(--green-strong, #15803d)">{{ $n($kpi['inscrits']) }}</div><div class="l">devenus clients · {{ $n($kpi['desinscrits']) }} désinscrit(s)</div></div>
    </div>
    <div class="toolbar">
        @foreach ($statuts as $k => $l)
            <a class="btn btn-sm {{ $statut === $k ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.prospection.index', ['statut' => $k]) }}">{{ $l }} ({{ (int) ($compte[$k] ?? 0) }})</a>
        @endforeach
    </div>
    <form class="toolbar" method="GET"><input type="hidden" name="statut" value="{{ $statut }}">
        <input class="input" name="q" value="{{ request('q') }}" placeholder="Entreprise ou e-mail"><button class="btn btn-primary btn-sm" type="submit">Chercher</button></form>

    <form method="POST" action="{{ route('admin.prospection.valider') }}">@csrf
        @if ($statut === 'a_valider' && $rows->count())
            <div class="toolbar"><button class="btn btn-red btn-sm" type="submit">Valider la sélection</button>
                <label class="small"><input type="checkbox" onclick="document.querySelectorAll('.sel').forEach(c => c.checked = this.checked)"> tout sélectionner</label></div>
        @endif
        <div class="table-wrap"><table class="table">
            <thead><tr>@if ($statut === 'a_valider')<th></th>@endif<th>Entreprise</th><th>Dernier marché</th><th>Contact trouvé</th><th></th></tr></thead>
            <tbody>@forelse ($rows as $r)
                <tr>
                    @if ($statut === 'a_valider')<td><input class="sel" type="checkbox" name="ids[]" value="{{ $r->id }}" @checked($r->confiance === 'haute')></td>@endif
                    <td style="max-width:280px"><strong>{{ $r->raison_sociale }}</strong>
                        <div class="muted small">{{ $r->nature ? ucfirst($r->nature) . ' · ' : '' }}{{ $r->nb_marches }} marché(s)</div></td>
                    <td class="small" style="max-width:360px">{{ \Illuminate\Support\Str::limit((string) $r->dernier_objet, 110) ?: '—' }}
                        <div class="muted">{{ $r->derniere_autorite }}{{ $r->dernier_marche_le ? ' · ' . \Carbon\Carbon::parse($r->dernier_marche_le)->translatedFormat('d M Y') : '' }}</div></td>
                    <td class="small">@if ($r->email)<strong>{{ $r->email }}</strong>
                            <span class="badge {{ $r->confiance === 'haute' ? 'badge-green' : 'badge-amber' }}">{{ $r->confiance ?: '—' }}</span>
                            @if ($r->contact_source)<div class="muted">{{ \Illuminate\Support\Str::limit($r->contact_source, 60) }}</div>@endif
                        @else<span class="muted">{{ $r->enrichissement === 'a_faire' ? 'pas encore cherché' : ($r->enrichissement === 'erreur' ? 'recherche en erreur' : 'introuvable') }}</span>@endif
                        @if ($r->clic_le)<div><span class="badge badge-green">a cliqué</span></div>@endif</td>
                    <td><div class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('admin.prospection.voir', $r->id) }}">Voir</a></div></td>
                </tr>
            @empty<tr><td colspan="5" class="empty">Rien dans cette liste.</td></tr>@endforelse</tbody>
        </table></div>
    </form>
    {{ $rows->links('includes.pagination') }}

    <h2 style="margin-top:28px">Derniers e-mails</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Envoyé</th><th>Entreprise</th><th>E-mail</th><th>État</th></tr></thead>
        <tbody>@forelse ($envois as $e)
            <tr><td class="small">{{ \Carbon\Carbon::parse($e->sent_at)->translatedFormat('d M H:i') }}</td>
                <td class="small"><a href="{{ route('admin.prospection.voir', $e->prospect_id) }}">{{ $e->raison_sociale }}</a><div class="muted">{{ $e->email }}</div></td>
                <td class="small"><span class="badge {{ $e->type === 'premier' ? 'badge-green' : 'badge-amber' }}">{{ $e->type === 'premier' ? 'Présentation' : 'Relance' }}</span> {{ $e->sujet }}</td>
                <td class="small">@if ($e->statut === 'envoye')<span class="badge badge-green">Envoyé</span>@else<span class="badge badge-red" title="{{ $e->erreur }}">Échec</span>@endif
                    @if ($e->clic_le)<span class="badge badge-green">clic</span>@endif @if ($e->pstatut === 'inscrit')<span class="badge badge-green">client</span>@elseif ($e->pstatut === 'desinscrit')<span class="badge badge-red">désinscrit</span>@endif</td></tr>
        @empty<tr><td colspan="4" class="empty">Aucun e-mail de prospection envoyé.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
