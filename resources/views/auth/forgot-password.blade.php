@extends('layouts.site')
@section('title', 'Mot de passe oublié — Le Consultant')
@section('content')
    @component('includes.auth-card', ['title' => 'Mot de passe oublié', 'subtitle' => 'Indiquez votre adresse e-mail : nous vous envoyons un lien pour choisir un nouveau mot de passe.'])
        @if (session('status') && strlen((string) session('status')) <= 25)
            <div class="notice notice-success" style="margin-bottom:18px">Si un compte existe avec cette adresse, un lien de réinitialisation vient de lui être envoyé.</div>
        @endif
        <form class="form-grid" method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field @error('email') has-error @enderror">
                <label for="email">Adresse e-mail</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Recevoir le lien</button>
        </form>
        <p class="muted small center" style="margin:20px 0 0"><a href="{{ route('login') }}">Retour à la connexion</a></p>
    @endcomponent
@endsection
