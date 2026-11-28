{{-- Inscription : $type = 1 (personne physique) ou 2 (personne morale). Envoyée à UserController@create. --}}
@extends('layouts.site')
@section('title', 'Créer un compte — Le Consultant')
@section('content')
    @component('includes.auth-card', ['title' => 'Créer votre compte', 'subtitle' => 'Votre compte permet de gérer vos alertes et votre abonnement.', 'width' => '640px'])
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;background:#f1f2f4;padding:4px;border-radius:12px;margin-bottom:22px" role="tablist">
            <a role="tab" aria-selected="{{ $type === 1 ? 'true' : 'false' }}" href="{{ route('register.physique') }}" class="btn {{ $type === 1 ? 'btn-primary' : '' }}" style="{{ $type === 1 ? '' : 'color:var(--text)' }}">Particulier</a>
            <a role="tab" aria-selected="{{ $type === 2 ? 'true' : 'false' }}" href="{{ route('register.morale') }}" class="btn {{ $type === 2 ? 'btn-primary' : '' }}" style="{{ $type === 2 ? '' : 'color:var(--text)' }}">Entreprise</a>
        </div>

        <form class="form-grid" method="POST" action="{{ route('registration') }}">
            @csrf
            <input type="hidden" name="typeActor" value="{{ $type }}">
            @if ($type === 1)
                <div class="grid grid-2" style="gap:16px">
                    <div class="field @error('nom') has-error @enderror"><label for="nom">Nom</label><input class="input" id="nom" name="nom" value="{{ old('nom') }}" autocomplete="family-name" required></div>
                    <div class="field @error('prenoms') has-error @enderror"><label for="prenoms">Prénoms</label><input class="input" id="prenoms" name="prenoms" value="{{ old('prenoms') }}" autocomplete="given-name" required></div>
                </div>
            @else
                <div class="grid grid-2" style="gap:16px">
                    <div class="field @error('nomSociete') has-error @enderror"><label for="nomSociete">Nom de l'entreprise</label><input class="input" id="nomSociete" name="nomSociete" value="{{ old('nomSociete') }}" autocomplete="organization" required></div>
                    <div class="field @error('societeType') has-error @enderror"><label for="societeType">Forme</label>
                        <select class="input" id="societeType" name="societeType">
                            @foreach (['Societe' => 'Société', 'SARL' => 'SARL', 'Etablissement' => 'Établissement', 'Autres' => 'Autre'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('societeType') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif
            <div class="field @error('adresse') has-error @enderror"><label for="adresse">Adresse</label><input class="input" id="adresse" name="adresse" value="{{ old('adresse') }}" autocomplete="street-address" required></div>
            <div class="grid grid-2" style="gap:16px">
                <div class="field @error('telephone') has-error @enderror"><label for="telephone">Téléphone</label><input class="input" id="telephone" name="telephone" type="tel" value="{{ old('telephone') }}" autocomplete="tel" placeholder="01 97 00 00 00" required></div>
                <div class="field @error('email') has-error @enderror"><label for="email">Adresse e-mail</label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
            </div>
            <div class="grid grid-2" style="gap:16px">
                <div class="field @error('password') has-error @enderror"><label for="password">Mot de passe</label><input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
                    <div class="hint">8 caractères au moins, avec une lettre et un chiffre.</div></div>
                <div class="field"><label for="password_confirmation">Confirmation</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
            </div>
            <label class="check"><input type="checkbox" name="alertes" value="1" @checked(old('alertes', true))> Je souhaite recevoir par e-mail les nouveaux marchés qui correspondent à mes alertes.</label>
            <label class="check @error('conditions') has-error @enderror"><input type="checkbox" name="conditions" value="1" required @checked(old('conditions'))>
                <span>J'accepte les @if (Route::has('legal.cgv'))<a href="{{ route('legal.cgv') }}" target="_blank">conditions générales</a>@else conditions générales @endif et la @if (Route::has('legal.confidentialite'))<a href="{{ route('legal.confidentialite') }}" target="_blank">politique de confidentialité</a>@else politique de confidentialité @endif.</span></label>
            <button class="btn btn-red btn-block" type="submit">Créer mon compte</button>
        </form>
        <p class="muted small center" style="margin:20px 0 0">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
    @endcomponent
@endsection
