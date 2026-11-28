@extends('layouts.admin')
@section('title', 'Catégories d\'autorités')
@section('content')
    <div class="page-title"><h1>Catégories d'autorités</h1></div>
    <form class="form-card toolbar" method="POST" action="{{ route('admin.categorie.add') }}" style="max-width:none;margin-bottom:16px">
        @csrf
        <input class="input" name="title" placeholder="Nouvelle catégorie (ex. : Ministères)" required style="flex:1;min-width:240px">
        <input class="input" name="abrev" placeholder="Abréviation" required style="width:140px">
        <button class="btn btn-primary btn-sm" type="submit">Ajouter</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Catégorie</th><th>Abréviation</th><th></th></tr></thead>
        <tbody>@forelse ($categories as $c)
            <tr><td>{{ $c->title }}</td><td>{{ $c->abreviation }}</td>
                <td><div class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('admin.categorie.edit', $c->id) }}">Modifier</a>
                    <form method="POST" action="{{ route('admin.ca.delete', $c->id) }}" data-confirm="Supprimer cette catégorie ?">@csrf @method('DELETE')<button class="btn btn-sm" style="color:var(--red-strong)">Supprimer</button></form></div></td></tr>
        @empty<tr><td colspan="3" class="empty">Aucune catégorie.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
