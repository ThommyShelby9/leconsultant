@extends('layouts.admin')
@section('title', 'Mon mot de passe')
@section('content')
    <div class="page-title"><h1>Mon mot de passe</h1></div>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.password.save') }}" style="max-width:520px">
        @csrf
        <div class="field"><label for="current_password">Mot de passe actuel</label><input class="input" id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
        <div class="field"><label for="password">Nouveau mot de passe</label><input class="input" id="password" name="password" type="password" required autocomplete="new-password"><div class="hint">10 caractères au moins, avec une lettre et un chiffre.</div></div>
        <div class="field"><label for="password_confirmation">Confirmation</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Changer le mot de passe</button></div>
    </form>
@endsection
