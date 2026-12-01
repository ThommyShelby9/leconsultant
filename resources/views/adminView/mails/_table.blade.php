{{-- Journal des e-mails (alertes, relances) : partagé par l'historique global et la fiche client. $client : afficher la colonne client. --}}
<div class="table-wrap"><table class="table">
    <thead><tr><th>Envoyé</th>@if ($client ?? true)<th>Client</th>@endif<th>E-mail</th><th>Offres</th><th>État</th></tr></thead>
    <tbody>@forelse ($rows as $m)
        @php($ids = json_decode((string) $m->offre_ids, true) ?: [])
        <tr>
            <td class="small" style="white-space:nowrap">{{ \Carbon\Carbon::parse($m->sent_at)->translatedFormat('d M Y') }}<div class="muted">{{ \Carbon\Carbon::parse($m->sent_at)->format('H:i') }}</div></td>
            @if ($client ?? true)
                <td class="small"><a href="{{ route('admin.client.show', $m->user_id) }}">{{ (($m->typeActor ?? 1) == 2 ? $m->nomSociete : trim(($m->prenoms ?? '') . ' ' . ($m->nom ?? ''))) ?: $m->email }}</a><div class="muted">{{ $m->email }}</div></td>
            @endif
            <td style="max-width:420px"><span class="badge {{ $m->type === 'alerte' ? 'badge-green' : 'badge-amber' }}">{{ $m->type === 'alerte' ? 'Alerte' : 'Relance' }}</span>
                <div class="small" style="margin-top:4px">{{ $m->sujet ?: '—' }}</div></td>
            <td class="small" style="max-width:360px">
                @if ($ids)
                    <details><summary>{{ count($ids) }} offre(s)</summary>
                        <ul style="margin:6px 0 0;padding-left:18px">@foreach ($ids as $oid)
                            <li>@if (isset($titres[$oid]))<a href="{{ route('admin.offre.see', $oid) }}">{{ \Illuminate\Support\Str::limit($titres[$oid], 90) }}</a>@else<span class="muted">offre supprimée</span>@endif</li>
                        @endforeach</ul></details>
                @else{{ $m->nb_offres }} offre(s)@endif
            </td>
            <td>@if ($m->statut === 'envoye')<span class="badge badge-green">Envoyé</span>@else<span class="badge badge-red" title="{{ $m->erreur }}">Échec</span><div class="muted small" style="max-width:220px">{{ \Illuminate\Support\Str::limit((string) $m->erreur, 120) }}</div>@endif</td>
        </tr>
    @empty<tr><td colspan="{{ ($client ?? true) ? 5 : 4 }}" class="empty">Aucun e-mail envoyé.</td></tr>@endforelse</tbody>
</table></div>
