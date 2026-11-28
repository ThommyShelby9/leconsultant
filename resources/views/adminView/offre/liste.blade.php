@extends('layouts.admin')
@section('title', 'Appels d\'offres')
@section('content')
    <div class="page-title"><h1>Appels d'offres</h1><a class="btn btn-red" href="{{ route('admin.offre.new') }}">Publier une offre</a></div>
    <form class="toolbar" method="GET">
        <input class="input" name="q" value="{{ request('q') }}" placeholder="Titre ou référence" style="min-width:260px">
        <select class="input" name="etat"><option value="">Toutes</option><option value="cours" @selected(request('etat') === 'cours')>En cours</option><option value="closes" @selected(request('etat') === 'closes')>Closes</option></select>
        <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Offre</th><th>Autorité</th><th>Zone</th><th>Clôture</th><th>Alertes</th><th></th></tr></thead>
        <tbody>@forelse ($offres as $o)
            @php($close = \Carbon\Carbon::parse($o->dateExpiration)->endOfDay()->isPast())
            <tr>
                <td style="max-width:420px"><strong>{{ \Illuminate\Support\Str::limit($o->titre, 110) }}</strong><div class="muted small">Réf. {{ $o->reference }} · publiée le {{ \Carbon\Carbon::parse($o->datePublication)->translatedFormat('d M Y') }}</div></td>
                <td class="small">{{ $o->autName }}</td>
                <td class="small">{{ $o->zone ?: '—' }}</td>
                <td>@if ($close)<span class="badge badge-gray">Close</span>@else{{ \Carbon\Carbon::parse($o->dateExpiration)->translatedFormat('d M Y') }}@endif</td>
                <td>@if ($o->alerted_at)<span class="badge badge-green">Traitées</span>@else<span class="badge badge-amber">En attente</span>@endif</td>
                <td><div class="row-actions">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.offre.see', $o->id) }}">Voir</a>
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.offre.edit', $o->id) }}">Modifier</a>
                    <form method="POST" action="{{ route('admin.offre.delete', $o->id) }}" data-confirm="Supprimer définitivement cette offre et son dossier ?">@csrf @method('DELETE')<button class="btn btn-sm" type="submit" style="color:var(--red-strong)">Supprimer</button></form>
                </div></td>
            </tr>
        @empty<tr><td colspan="6" class="empty">Aucune offre.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $offres->links('includes.pagination') }}
@endsection
