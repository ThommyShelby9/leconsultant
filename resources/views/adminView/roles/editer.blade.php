@extends('layouts.admin')
@section('title', $role->exists ? 'Rôle : ' . $role->nom : 'Nouveau rôle')
@section('content')
    <div class="page-title"><h1>{{ $role->exists ? 'Rôle : ' . $role->nom : 'Nouveau rôle' }}</h1><a class="btn btn-outline" href="{{ route('admin.roles.index') }}">← Rôles</a></div>
    @if ($role->exists && $role->membres->count())
        <p class="muted">Attribué à : {{ $role->membres->pluck('name')->implode(', ') }}. Les changements s'appliquent immédiatement.</p>
    @endif
    <form method="POST" action="{{ route('admin.roles.enregistrer') }}" class="form-card" style="max-width:980px">@csrf
        @if ($role->exists)<input type="hidden" name="id" value="{{ $role->id }}">@endif
        <div class="toolbar">
            <input class="input" name="nom" value="{{ old('nom', $role->nom) }}" placeholder="Nom du rôle (ex. Commercial)" required>
            <input class="input" name="description" value="{{ old('description', $role->description) }}" placeholder="Description (facultatif)" style="flex:1">
        </div>
        @php($coches = old('permissions', $role->permissions ?? []))
        @foreach ($groupes as $groupe => $perms)
            <h3 style="margin:18px 0 6px">{{ $groupe }}</h3>
            @foreach ($perms as $k => [$g, $libelle, $detail])
                <label style="display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-bottom:1px solid #f0efe9;cursor:pointer">
                    <input type="checkbox" name="permissions[]" value="{{ $k }}" @checked(in_array($k, $coches, true)) style="margin-top:3px">
                    <span><strong>{{ $libelle }}</strong><span class="muted small" style="display:block">{{ $detail }}</span></span>
                </label>
            @endforeach
        @endforeach
        <div class="toolbar" style="margin-top:18px">
            <button class="btn btn-red" type="submit">Enregistrer le rôle</button>
        </div>
    </form>
    @if ($role->exists)
        <form method="POST" action="{{ route('admin.roles.supprimer', $role->id) }}" style="margin-top:12px">@csrf
            <button class="btn btn-outline btn-sm" type="submit" onclick="return confirm('Supprimer ce rôle ?')">Supprimer ce rôle</button></form>
    @endif
@endsection
