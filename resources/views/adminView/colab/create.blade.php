@extends('layouts.admin')
@section('title', 'Nouveau collaborateur')
@section('content')
    <div class="page-title"><h1>Nouveau collaborateur</h1></div>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.colab.save') }}" style="max-width:620px">
        @csrf
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="pseudo">Nom</label><input class="input" id="pseudo" name="pseudo" maxlength="60" value="{{ old('pseudo') }}" required></div>
            <div class="field"><label for="email">E-mail</label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required></div>
        </div>
        <div class="field"><label for="role">Rôle</label><select class="input" id="role" name="role">@foreach (\App\Http\Middleware\AdminAccess::ROLES as $k => $l)<option value="{{ $k }}" @selected(old('role', 2) == $k)>{{ $l }}</option>@endforeach</select>
            <div class="hint">Rédacteur : offres et référentiels. Gestion du site : formations et services. Tous les droits : tout, y compris clients, paiements et équipe.</div></div>
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="mdp">Mot de passe provisoire</label><input class="input" id="mdp" name="mdp" type="password" autocomplete="new-password" required><div class="hint">10 caractères au moins, avec une lettre et un chiffre.</div></div>
            <div class="field"><label for="mdp1">Confirmation</label><input class="input" id="mdp1" name="mdp1" type="password" autocomplete="new-password" required></div>
        </div>
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.colab.list') }}">Annuler</a><button class="btn btn-primary">Créer le compte</button></div>
    </form>
@endsection
