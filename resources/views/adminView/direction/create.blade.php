@extends('layouts.admin')
@section('title', 'Nouvelle direction')
@section('content')
    <div class="page-title"><h1>Nouvelle direction ou service</h1></div>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.direction.new.save') }}" style="max-width:620px">
        @csrf <input type="hidden" name="type_page" value="direct">
        <div class="field"><label for="autorite">Autorité contractante</label>
            <select class="input" id="autorite" name="autorite" required><option value="">Choisir…</option>@foreach (\App\Models\Autorite::orderBy('name')->get(['id', 'name']) as $a)<option value="{{ $a->id }}" @selected(old('autorite') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="nom">Nom</label><input class="input" id="nom" name="nom" maxlength="60" value="{{ old('nom') }}" required></div>
            <div class="field"><label for="abrev">Abréviation</label><input class="input" id="abrev" name="abrev" maxlength="8" value="{{ old('abrev') }}" required></div>
        </div>
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.direction.list') }}">Annuler</a><button class="btn btn-primary">Enregistrer</button></div>
    </form>
@endsection
