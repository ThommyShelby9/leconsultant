@extends('layouts.admin')
@section('title', 'Clients')
@section('content')
    @php($all = collect($userPhys)->merge($userMor)->sortByDesc('created_at'))
    @php($subs = DB::table('abonnements')->where('dateFin', '>=', now())->where(fn ($q) => $q->where('stop', false)->orWhereNull('stop'))->groupBy('idUser')->selectRaw('idUser, max(dateFin) as fin')->pluck('fin', 'idUser'))
    <div class="page-title"><h1>Clients</h1><span class="muted">{{ $all->count() }} compte(s) · {{ $subs->count() }} abonné(s)</span></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Client</th><th>Contact</th><th>Inscription</th><th>Abonnement</th><th>Compte</th><th></th></tr></thead>
        <tbody>@forelse ($all as $u)
            <tr>
                <td><strong><a href="{{ route('admin.client.show', $u->id) }}">{{ ($u->typeActor == 2 ? $u->nomSociete : trim($u->prenoms . ' ' . $u->nom)) ?: $u->email }}</a></strong><div class="muted small">{{ $u->typeActor == 2 ? ($u->typeSociete ?: 'Entreprise') : 'Particulier' }}</div></td>
                <td class="small">{{ $u->email }}<div class="muted">{{ ($u->typeActor == 2 ? $u->telephoneSociete : null) ?: $u->telephone }}</div></td>
                <td class="small">{{ $u->created_at ? \Carbon\Carbon::parse($u->created_at)->translatedFormat('d M Y') : '—' }}</td>
                <td>@if (isset($subs[$u->id]))<span class="badge badge-green">jusqu'au {{ \Carbon\Carbon::parse($subs[$u->id])->translatedFormat('d M Y') }}</span>@else<span class="badge badge-gray">Aucun</span>@endif</td>
                <td>@if ((int) $u->isActif === 1)<span class="badge badge-green">Actif</span>@else<span class="badge badge-red">Désactivé</span>@endif</td>
                <td><div class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('admin.client.show', $u->id) }}">Voir</a><form method="POST" action="{{ route('admin.client.toggle', $u->id) }}" data-confirm="{{ (int) $u->isActif === 1 ? 'Désactiver ce client ? Il ne pourra plus se connecter ni recevoir d\'alertes.' : 'Réactiver ce client ?' }}">@csrf<button class="btn btn-sm {{ (int) $u->isActif === 1 ? '' : 'btn-outline' }}" style="{{ (int) $u->isActif === 1 ? 'color:var(--red-strong)' : '' }}">{{ (int) $u->isActif === 1 ? 'Désactiver' : 'Réactiver' }}</button></form></div></td>
            </tr>
        @empty<tr><td colspan="6" class="empty">Aucun client.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
