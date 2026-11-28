@extends('layouts.site')
@section('title', 'Nouveau mot de passe — Le Consultant')
@section('content')
    @component('includes.auth-card', ['title' => 'Nouveau mot de passe', 'subtitle' => 'Choisissez un mot de passe d\'au moins 8 caractères, avec au moins une lettre et un chiffre.'])
        <form class="form-grid" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">
            <div class="field @error('email') has-error @enderror">
                <label for="email">Adresse e-mail</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email', request('email')) }}" autocomplete="email" required>
            </div>
            <div class="field @error('password') has-error @enderror">
                <label for="password">Nouveau mot de passe</label>
                <input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmez le mot de passe</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Enregistrer</button>
        </form>
    @endcomponent
@endsection
