@extends('layouts.admin')
@section('title', 'Collaborateurs')
@section('content')
    <div class="page-title"><h1>Collaborateurs</h1><div class="row-actions">@if (auth('admin')->user()->is_super)<a class="btn btn-outline" href="{{ route('admin.roles.index') }}">Rôles et permissions</a>@endif<a class="btn btn-red" href="{{ route('admin.colab.new') }}">Nouveau collaborateur</a></div></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle et permissions</th><th>État</th><th></th></tr></thead>
        <tbody>@foreach ($admins as $a)
            <tr><td><strong>{{ $a->name }}</strong></td><td class="small">{{ $a->email }}</td>
                <td class="small" style="max-width:460px">@if ($a->is_super)<span class="badge badge-red">Super administrateur</span> <span class="muted">tous les droits</span>
                    @else<span class="badge">{{ $a->adminRole->nom ?? 'Sans rôle : aucun accès' }}</span>
                        <div class="muted" style="margin-top:4px">{{ collect($a->permissions())->map(fn ($p) => \App\Support\AdminPermissions::LISTE[$p][1])->implode(' · ') ?: 'aucune permission' }}</div>@endif</td>
                <td>@if ((int) $a->isActif === 1)<span class="badge badge-green">Actif</span>@else<span class="badge badge-red">Bloqué</span>@endif</td>
                <td><div class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('admin.colab.edit', $a->id) }}">Modifier</a>
                    @if ((int) $a->id !== (int) auth('admin')->id())
                        <form method="POST" action="{{ (int) $a->isActif === 1 ? route('admin.colab.block', $a->id) : route('admin.colab.unblock', $a->id) }}" data-confirm="{{ (int) $a->isActif === 1 ? 'Bloquer ce collaborateur ? Sa session sera coupée.' : 'Débloquer ce collaborateur ?' }}">@csrf<button class="btn btn-sm" style="{{ (int) $a->isActif === 1 ? 'color:var(--red-strong)' : '' }}">{{ (int) $a->isActif === 1 ? 'Bloquer' : 'Débloquer' }}</button></form>
                    @endif</div></td></tr>
        @endforeach</tbody>
    </table></div>
@endsection
