@extends('layouts.admin')
@section('title', $pack ? 'Modifier la formule' : 'Nouvelle formule')
@section('content')
    <div class="page-title"><h1>{{ $pack ? 'Modifier la formule' : 'Nouvelle formule' }}</h1></div>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.pack.save') }}" style="max-width:620px">
        @csrf
        @if ($pack)<input type="hidden" name="id" value="{{ $pack->id }}">@endif
        <div class="field"><label for="titre">Nom</label><input class="input" id="titre" name="titre" maxlength="40" value="{{ old('titre', $pack->titre ?? '') }}" required></div>
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="prix">Prix mensuel (F CFA)</label><input class="input" id="prix" name="prix" type="number" min="100" value="{{ old('prix', $pack->prix ?? '') }}" required></div>
            <div class="field"><label for="max_alertes">Alertes actives</label><input class="input" id="max_alertes" name="max_alertes" type="number" min="1" value="{{ old('max_alertes', $pack->max_alertes ?? '') }}" placeholder="Vide = illimitées"></div>
        </div>
        <label class="check"><input type="hidden" name="payant" value="0"><input type="checkbox" name="payant" value="1" @checked(old('payant', $pack->payant ?? 1))> En vente (proposée aux clients)</label>
        <p class="muted small" style="margin:0">Un changement de prix vaut pour les prochains paiements ; les abonnements déjà payés ne changent pas.</p>
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.pack.list') }}">Annuler</a><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
@endsection
