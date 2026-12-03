@extends('layouts.admin')
@section('title', 'Rôles et permissions')
@section('content')
    <div class="page-title"><h1>Rôles et permissions</h1><a class="btn btn-red" href="{{ route('admin.roles.nouveau') }}">Nouveau rôle</a></div>
    <p class="muted">Chaque collaborateur a un rôle ; chaque rôle donne une liste précise de permissions. Le super administrateur a tous les droits et est le seul à gérer les rôles.
        Une page qui n'est rattachée à aucune permission est réservée au super administrateur.</p>

    <h2>Rôles</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Rôle</th><th>Permissions</th><th>Collaborateurs</th><th></th></tr></thead>
        <tbody>@forelse ($roles as $r)
            <tr><td style="max-width:260px"><strong>{{ $r->nom }}</strong><div class="muted small">{{ $r->description }}</div></td>
                <td class="small" style="max-width:480px">@forelse ($r->permissions ?? [] as $p)<span class="badge badge-green" style="margin:2px">{{ \App\Support\AdminPermissions::LISTE[$p][1] ?? $p }}</span>@empty<span class="muted">aucune</span>@endforelse</td>
                <td class="small">{{ $r->membres_count }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('admin.roles.editer', $r->id) }}">Modifier</a></td></tr>
        @empty<tr><td colspan="4" class="empty">Aucun rôle.</td></tr>@endforelse</tbody>
    </table></div>

    <h2 style="margin-top:28px">Qui a accès à quoi</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Permission</th>@foreach ($admins as $a)<th class="small" style="text-align:center">{{ $a->name }}<div class="muted" style="font-weight:normal">{{ $a->is_super ? 'Super administrateur' : ($a->adminRole->nom ?? 'sans rôle') }}{{ (int) $a->isActif !== 1 ? ' · bloqué' : '' }}</div></th>@endforeach</tr></thead>
        <tbody>@foreach ($groupes as $groupe => $perms)
            <tr><td colspan="{{ 1 + $admins->count() }}" style="background:#fafaf8;font-weight:bold">{{ $groupe }}</td></tr>
            @foreach ($perms as $k => [$g, $libelle, $detail])
                <tr><td class="small" style="max-width:420px"><strong>{{ $libelle }}</strong><div class="muted">{{ $detail }}</div></td>
                    @foreach ($admins as $a)<td style="text-align:center">{!! in_array($k, $a->permissions(), true) ? '<span style="color:#15803d;font-weight:bold">✓</span>' : '<span class="muted">—</span>' !!}</td>@endforeach</tr>
            @endforeach
        @endforeach
            <tr><td class="small"><strong>Rôles et permissions</strong><div class="muted">Créer, modifier et supprimer les rôles.</div></td>
                @foreach ($admins as $a)<td style="text-align:center">{!! $a->is_super ? '<span style="color:#15803d;font-weight:bold">✓</span>' : '<span class="muted">—</span>' !!}</td>@endforeach</tr>
        </tbody>
    </table></div>
@endsection
