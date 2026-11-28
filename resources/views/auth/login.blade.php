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
        <p class="muted small center" style="margin:20px 0 0">Pas encore de compte ? <a href="{{ route('alerte') }}">Créez votre alerte</a> pour commencer.</p>
    @endcomponent
@endsection
