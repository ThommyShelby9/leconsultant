@extends('layouts.account')
@section('title', 'Mot de passe — Le Consultant')
@section('account')
    <div class="page-title"><h1>Mot de passe</h1></div>
    <div class="card" style="max-width:560px">
        @if (session('status') === 'password-updated')<div class="notice notice-success" style="margin-bottom:16px">Votre mot de passe a été modifié.</div>@endif
        @if ($errors->updatePassword->any())<div class="notice notice-error" style="margin-bottom:16px">{{ $errors->updatePassword->first() }}</div>@endif
        <form class="form-grid" method="POST" action="{{ route('user-password.update') }}">
            @csrf @method('PUT')
            <div class="field"><label for="current_password">Mot de passe actuel</label><input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div class="field"><label for="password">Nouveau mot de passe</label><input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
                <div class="hint">8 caractères au moins, avec une lettre et un chiffre.</div></div>
            <div class="field"><label for="password_confirmation">Confirmation</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
            <button class="btn btn-primary" type="submit">Changer le mot de passe</button>
        </form>
    </div>
@endsection
