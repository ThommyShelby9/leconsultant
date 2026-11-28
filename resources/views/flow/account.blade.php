@extends('layouts.site')
@section('title', 'Créer votre compte — Le Consultant')
@section('content')
<section class="section" style="padding-top:40px">
    <div class="container" style="max-width:720px">
        @include('flow.steps')
        <div class="card" style="padding:32px">
            <h1 style="font-size:1.7rem;margin-bottom:6px">Créez votre compte</h1>
            <p class="muted">Vos alertes arriveront à l'adresse e-mail indiquée ici. Vous serez connecté automatiquement.</p>
            @if ($errors->any())
                <div class="notice notice-error" style="margin:14px 0">
                    @if ($errors->has('email') && str_contains($errors->first('email'), 'existe déjà'))
                        {{ $errors->first('email') }} <a href="{{ route('login') }}">Se connecter</a>
                    @else
                        Vérifiez les champs signalés.
                    @endif
                </div>
            @endif

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;background:#f1f2f4;padding:4px;border-radius:12px;margin:18px 0 22px" role="tablist">
                <a role="tab" aria-selected="{{ $type === 1 ? 'true' : 'false' }}" href="{{ route('flow.compte', ['type' => 1]) }}" class="btn {{ $type === 1 ? 'btn-primary' : '' }}" style="{{ $type === 1 ? '' : 'color:var(--text)' }}">Particulier</a>
                <a role="tab" aria-selected="{{ $type === 2 ? 'true' : 'false' }}" href="{{ route('flow.compte', ['type' => 2]) }}" class="btn {{ $type === 2 ? 'btn-primary' : '' }}" style="{{ $type === 2 ? '' : 'color:var(--text)' }}">Entreprise</a>
            </div>

            <form class="form-grid" method="POST" action="{{ route('flow.compte.save') }}">
                @csrf
                <input type="hidden" name="typeActor" value="{{ $type }}">
                @if ($type === 1)
                    <div class="grid grid-2" style="gap:16px">
                        <div class="field @error('nom') has-error @enderror"><label for="nom">Nom</label><input class="input" id="nom" name="nom" value="{{ old('nom') }}" autocomplete="family-name" required>@error('nom')<div class="error-text">{{ $message }}</div>@enderror</div>
                        <div class="field @error('prenoms') has-error @enderror"><label for="prenoms">Prénoms</label><input class="input" id="prenoms" name="prenoms" value="{{ old('prenoms') }}" autocomplete="given-name" required>@error('prenoms')<div class="error-text">{{ $message }}</div>@enderror</div>
                    </div>
                @else
                    <div class="grid grid-2" style="gap:16px">
                        <div class="field @error('nomSociete') has-error @enderror"><label for="nomSociete">Nom de l'entreprise</label><input class="input" id="nomSociete" name="nomSociete" value="{{ old('nomSociete') }}" autocomplete="organization" required>@error('nomSociete')<div class="error-text">{{ $message }}</div>@enderror</div>
                        <div class="field"><label for="societeType">Forme</label>
                            <select class="input" id="societeType" name="societeType">
                                @foreach (['Societe' => 'Société', 'SARL' => 'SARL', 'Etablissement' => 'Établissement', 'Autres' => 'Autre'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('societeType') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif
                <div class="field @error('adresse') has-error @enderror"><label for="adresse">Adresse</label><input class="input" id="adresse" name="adresse" value="{{ old('adresse') }}" autocomplete="street-address" required>@error('adresse')<div class="error-text">{{ $message }}</div>@enderror</div>
                <div class="grid grid-2" style="gap:16px">
                    <div class="field @error('telephone') has-error @enderror"><label for="telephone">Téléphone</label><input class="input" id="telephone" name="telephone" type="tel" value="{{ old('telephone') }}" autocomplete="tel" placeholder="01 97 00 00 00" required>@error('telephone')<div class="error-text">{{ $message }}</div>@enderror</div>
                    <div class="field @error('email') has-error @enderror"><label for="email">Adresse e-mail</label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<div class="error-text">{{ $message }}</div>@enderror</div>
                </div>
                <div class="grid grid-2" style="gap:16px">
                    <div class="field @error('password') has-error @enderror"><label for="password">Mot de passe</label><input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
                        @error('password')<div class="error-text">{{ $message }}</div>@else<div class="hint">8 caractères au moins, avec une lettre et un chiffre.</div>@enderror</div>
                    <div class="field"><label for="password_confirmation">Confirmation</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
                </div>
                <label class="check @error('conditions') has-error @enderror"><input type="checkbox" name="conditions" value="1" required @checked(old('conditions'))>
                    <span>J'accepte les @if (Route::has('legal.cgv'))<a href="{{ route('legal.cgv') }}" target="_blank">conditions générales</a>@else conditions générales @endif et la @if (Route::has('legal.confidentialite'))<a href="{{ route('legal.confidentialite') }}" target="_blank">politique de confidentialité</a>@else politique de confidentialité @endif.</span></label>
                @error('conditions')<div class="error-text">{{ $message }}</div>@enderror
                <div style="display:flex;justify-content:space-between;gap:12px;margin-top:8px">
                    <a class="btn btn-outline" href="{{ route('tarifs') }}">‹ Formule</a>
                    <button class="btn btn-red" type="submit">Créer mon compte et payer</button>
                </div>
            </form>
        </div>
        <p class="muted small center" style="margin-top:16px">Déjà client ? <a href="{{ route('login') }}">Connectez-vous</a> : votre alerte sera conservée.</p>
    </div>
</section>
@endsection
