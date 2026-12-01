@extends('layouts.admin')
@section('title', 'Offres collectées')
@section('content')
    @php($libelles = ['en_attente' => 'À approuver', 'approuvee' => 'Publiées', 'rejetee' => 'Rejetées', 'doublon' => 'Doublons'])
    <div class="page-title"><h1>Offres collectées</h1><a class="btn btn-outline" href="{{ route('admin.collecte.sources') }}">Sources de collecte</a></div>
    <p class="muted">Avis trouvés automatiquement 3 fois par jour (6 h, 12 h, 18 h). Rien n'est publié sans votre approbation.
        IA ce mois-ci : {{ (int) ($ia->appels ?? 0) }} appel(s), {{ number_format((int) ($ia->e ?? 0) + (int) ($ia->s ?? 0), 0, ',', ' ') }} jetons.</p>
    <div class="toolbar">
        @foreach ($libelles as $k => $l)
            <a class="btn btn-sm {{ $statut === $k ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.collecte.index', ['statut' => $k]) }}">{{ $l }} ({{ (int) ($compte[$k] ?? 0) }})</a>
        @endforeach
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Avis</th><th>Source</th><th>Clôture</th><th>Extraction</th><th></th></tr></thead>
        <tbody>@forelse ($rows as $r)
            @php($d = json_decode($r->donnees, true) ?: [])
            <tr>
                <td style="max-width:460px"><strong>{{ \Illuminate\Support\Str::limit($r->titre, 120) }}</strong>
                    <div class="muted small">{{ $d['autorite'] ?? '' }}{{ !empty($d['procedure']) ? ' · ' . (\App\Support\MarchesPublics::PROCEDURES[$d['procedure']] ?? $d['procedure']) : '' }}{{ !empty($d['reference']) ? ' · réf. ' . $d['reference'] : '' }}</div>
                    @if ($r->motif_rejet)<div class="small" style="color:var(--red-strong)">{{ $r->motif_rejet }}</div>@endif
                    @if ($r->doublon_motif)<div class="small" style="color:var(--red-strong)">⚠ {{ $r->doublon_motif }} —
                        @if ($r->doublon_offre_id)<a href="{{ route('admin.offre.see', $r->doublon_offre_id) }}">offre en ligne</a>@elseif ($r->doublon_proposee_id)<a href="{{ route('admin.collecte.voir', $r->doublon_proposee_id) }}">autre proposition</a>@else<span class="muted">élément d'origine introuvable</span>@endif</div>@endif</td>
                <td class="small">{{ $r->source ?: '—' }}<div class="muted">{{ \Carbon\Carbon::parse($r->created_at)->translatedFormat('d M H:i') }}</div></td>
                <td class="small">{{ !empty($d['date_limite']) ? \Carbon\Carbon::parse($d['date_limite'])->translatedFormat('d M Y') : '—' }}</td>
                <td><span class="badge {{ $r->confiance >= 80 ? 'badge-green' : ($r->confiance >= 50 ? 'badge-amber' : 'badge-red') }}">{{ $r->methode === 'ia' ? 'IA' : 'Sans IA' }} · {{ $r->confiance }} %</span></td>
                <td><div class="row-actions">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.collecte.voir', $r->id) }}">Voir</a>
                    @if ($statut === 'en_attente')<a class="btn btn-red btn-sm" href="{{ route('admin.offre.new', ['proposee' => $r->id]) }}">Préparer la publication</a>@endif
                    @if ($r->offre_id)<a class="btn btn-outline btn-sm" href="{{ route('admin.offre.see', $r->offre_id) }}">Offre publiée</a>@endif
                </div></td>
            </tr>
        @empty<tr><td colspan="5" class="empty">Rien dans cette liste.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $rows->links('includes.pagination') }}
@endsection
