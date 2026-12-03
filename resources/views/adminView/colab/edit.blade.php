@extends('layouts.admin')
@section('title', 'Modifier le collaborateur')
@section('content')
    <div class="page-title"><h1>Modifier le collaborateur</h1></div>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.colab.edit.save') }}" style="max-width:620px">
        @csrf <input type="hidden" name="id" value="{{ $admin->id }}">
        <div class="field"><label for="pseudo">Nom</label><input class="input" id="pseudo" name="pseudo" maxlength="60" value="{{ old('pseudo', $admin->name) }}" required></div>
        <div class="field"><label>E-mail</label><input class="input" value="{{ $admin->email }}" disabled></div>
        @include('adminView.colab._role', ['admin' => $admin])
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.colab.list') }}">Annuler</a><button class="btn btn-primary">Enregistrer</button></div>
    </form>
@endsection
