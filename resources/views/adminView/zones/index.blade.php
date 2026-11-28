@extends('layouts.admin')
@section('title', 'Zones')
@section('content')
    <div class="page-title"><h1>Zones</h1></div>
    <p class="muted">Départements et communes proposés aux clients dans leurs alertes et sur les offres.</p>
    <form class="form-card toolbar" method="POST" action="{{ route('admin.zone.save') }}" style="max-width:none;margin-bottom:16px">
        @csrf
        <input class="input" name="nom" placeholder="Nouvelle zone (ex. : Abomey-Calavi)" required style="flex:1;min-width:220px">
        <select class="input" name="type"><option value="commune">Commune</option><option value="departement">Département</option></select>
        <input class="input" name="ordre" type="number" min="0" placeholder="Ordre" style="width:100px">
        <button class="btn btn-primary btn-sm" type="submit">Ajouter</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Zone</th><th>Type</th><th>Ordre</th><th>Statut</th><th></th></tr></thead>
        <tbody>@foreach ($zones as $z)
            <tr>
                <td colspan="3" style="padding:6px 14px">
                    <form class="toolbar" method="POST" action="{{ route('admin.zone.save') }}" style="margin:0">
                        @csrf <input type="hidden" name="id" value="{{ $z->id }}">
                        <input class="input" name="nom" value="{{ $z->nom }}" required style="flex:1;min-width:180px">
                        <select class="input" name="type"><option value="departement" @selected($z->type === 'departement')>Département</option><option value="commune" @selected($z->type === 'commune')>Commune</option></select>
                        <input class="input" name="ordre" type="number" min="0" value="{{ $z->ordre }}" style="width:90px">
                        <button class="btn btn-outline btn-sm" type="submit">Enregistrer</button>
                    </form>
                </td>
                <td>@if ($z->actif)<span class="badge badge-green">Visible</span>@else<span class="badge badge-gray">Masquée</span>@endif</td>
                <td><form method="POST" action="{{ route('admin.zone.toggle', $z->id) }}">@csrf<button class="btn btn-sm" type="submit">{{ $z->actif ? 'Masquer' : 'Afficher' }}</button></form></td>
            </tr>
        @endforeach</tbody>
    </table></div>
@endsection
