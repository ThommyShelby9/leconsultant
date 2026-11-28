@extends('layouts.site')
@section('title', 'Connexion — Le Consultant')
@section('content')
    @component('includes.auth-card', ['title' => 'Connexion', 'subtitle' => 'Accédez à vos alertes, à votre abonnement et aux appels d\'offres.'])
        <form class="form-grid" method="POST" action="{{ route('login') }}">
            @csrf
            <div class="field @error('email') has-error @enderror">
                <label for="email">Adresse e-mail</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            </div>
            <div class="field @error('password') has-error @enderror">
                <label for="password">Mot de passe</label>
                <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
                <div class="hint"><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></div>
            </div>
            <label class="check"><input type="checkbox" name="remember" value="1"> Rester connecté sur cet appareil</label>
            <button class="btn btn-primary btn-block" type="submit">Se connecter</button>
        </form>
        <div style="border-top:1px solid var(--border);margin-top:22px;padding-top:18px;text-align:center">
            <p class="muted small" style="margin:0 0 10px">Pas encore de compte ? L'inscription commence par votre alerte : vos critères, votre formule, puis votre compte.</p>
            <a class="btn btn-outline btn-block" href="{{ route('alerte') }}">Créer un compte</a>
        </div>
    @endcomponent
@endsection
