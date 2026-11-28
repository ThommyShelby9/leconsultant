@extends('layouts.account')
@section('title', 'Modifier mes informations — Le Consultant')
@section('account')
    @php($pro = (int) $infos->typeActor === 2)
    <div class="page-title"><h1>Modifier mes informations</h1></div>
    <div class="card">
        @if ($errors->any())<div class="notice notice-error" style="margin-bottom:16px">{{ $errors->first() }}</div>@endif
        <form class="form-grid" method="POST" action="{{ route('save.edit.compte') }}">
            @csrf
            <input type="hidden" name="idUser" value="{{ $infos->id }}">
            @if ($pro)
                <div class="grid grid-2" style="gap:16px">
                    <div class="field"><label for="nomSociete">Nom de l'entreprise</label><input class="input" id="nomSociete" name="nomSociete" value="{{ old('nomSociete', $infos->nomSociete) }}" required></div>
                    <div class="field"><label for="societeType">Forme</label>
                        <select class="input" id="societeType" name="societeType">
                            @foreach (['Societe' => 'Société', 'SARL' => 'SARL', 'Etablissement' => 'Établissement', 'Autres' => 'Autre'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('societeType', $infos->typeSociete) === $v)>{{ $l }}</option>
                            @endforeach
                        </select></div>
                </div>
            @else
                <div class="grid grid-2" style="gap:16px">
                    <div class="field"><label for="nom">Nom</label><input class="input" id="nom" name="nom" value="{{ old('nom', $infos->nom) }}" required></div>
                    <div class="field"><label for="prenoms">Prénoms</label><input class="input" id="prenoms" name="prenoms" value="{{ old('prenoms', $infos->prenoms) }}" required></div>
                </div>
            @endif
            <div class="field"><label for="adresse">Adresse</label><input class="input" id="adresse" name="adresse" value="{{ old('adresse', $pro ? ($infos->adresseSociete ?: $infos->adresse) : $infos->adresse) }}" required></div>
            <div class="field"><label for="telephone">Téléphone</label><input class="input" id="telephone" name="telephone" inputmode="numeric" value="{{ old('telephone', $pro ? ($infos->telephoneSociete ?: $infos->telephone) : $infos->telephone) }}" required>
                <div class="hint">Chiffres uniquement, sans espace.</div></div>
            <p class="muted small" style="margin:0">L'adresse e-mail ({{ $infos->email }}) ne se modifie pas ici : écrivez-nous si elle doit changer.</p>
            <div style="display:flex;gap:12px;justify-content:flex-end">
                <a class="btn btn-outline" href="{{ route('moncompte') }}">Annuler</a>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
            </div>
        </form>
    </div>
@endsection
