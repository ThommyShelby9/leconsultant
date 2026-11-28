@extends('layouts.admin')
@section('title', $pack ? 'Modifier la formule' : 'Nouvelle formule')
@section('content')
    <div class="page-title"><h1>{{ $pack ? 'Modifier la formule' : 'Nouvelle formule' }}</h1></div>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.pack.save') }}">
        @csrf
        @if ($pack)<input type="hidden" name="id" value="{{ $pack->id }}">@endif
        <div class="field"><label for="titre">Nom</label><input class="input" id="titre" name="titre" maxlength="40" value="{{ old('titre', $pack->titre ?? '') }}" required></div>
        <div class="grid grid-3" style="gap:16px">
            <div class="field"><label for="prix">Prix (F CFA)</label><input class="input" id="prix" name="prix" type="number" min="100" value="{{ old('prix', $pack->prix ?? '') }}" required></div>
            <div class="field"><label for="nombre">Durée</label><input class="input" id="nombre" name="nombre" type="number" min="1" max="36" value="{{ old('nombre', $pack->nombre ?? 1) }}" required></div>
            <div class="field"><label for="modalite">Unité</label><select class="input" id="modalite" name="modalite">@foreach (['Jour', 'Semaine', 'Mois', 'An'] as $m)<option @selected(old('modalite', $pack->modalite ?? 'Mois') === $m)>{{ $m }}</option>@endforeach</select></div>
        </div>
        <p class="muted small" style="margin:0">Un changement de prix ou de durée vaut pour les prochains paiements ; les abonnements déjà payés gardent leur date de fin.</p>
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.pack.list') }}">Annuler</a><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
@endsection
