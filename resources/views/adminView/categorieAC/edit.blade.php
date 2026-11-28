@extends('layouts.admin')
@section('title', 'Modifier la catégorie')
@section('content')
    <div class="page-title"><h1>Modifier la catégorie</h1></div>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.categorie.edit.save') }}" style="max-width:560px">
        @csrf <input type="hidden" name="id" value="{{ $categorie->id }}">
        <div class="field"><label for="title">Catégorie</label><input class="input" id="title" name="title" value="{{ old('title', $categorie->title) }}" required></div>
        <div class="field"><label for="abrev">Abréviation</label><input class="input" id="abrev" name="abrev" value="{{ old('abrev', $categorie->abreviation) }}" required></div>
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.categorie.list') }}">Annuler</a><button class="btn btn-primary">Enregistrer</button></div>
    </form>
@endsection
