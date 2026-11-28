@extends('layouts.account')
@section('title', 'Mon compte — Le Consultant')
@section('account')
    @php($pro = (int) $infos->typeActor === 2)
    <div class="page-title">
        <h1>Mon compte</h1>
        <a class="btn btn-outline" href="{{ route('moncompte.edit') }}">Modifier mes informations</a>
    </div>
    <div class="card" style="margin-bottom:18px">
        <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
            <img src="{{ $infos->logo ? asset('storage/' . $infos->logo) : asset('profil_default.jpg') }}" alt="" style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:1px solid var(--border)">
            <div style="flex:1">
                <div style="font-weight:700;font-size:1.15rem;color:var(--ink)">{{ $pro ? $infos->nomSociete : trim($infos->prenoms . ' ' . $infos->nom) }}</div>
                <div class="muted">{{ $pro ? ($infos->typeSociete ?: 'Entreprise') : 'Particulier' }}</div>
            </div>
            <a class="btn btn-sm btn-outline" href="{{ route('moncompte.photo') }}">{{ $pro ? 'Changer le logo' : 'Changer la photo' }}</a>
        </div>
        <dl class="summary" style="margin-top:20px">
            <dt>Adresse e-mail</dt><dd>{{ $infos->email }}</dd>
            <dt>Téléphone</dt><dd>{{ ($pro ? $infos->telephoneSociete : null) ?: $infos->telephone ?: '—' }}</dd>
            <dt>Adresse</dt><dd>{{ ($pro ? $infos->adresseSociete : null) ?: $infos->adresse ?: '—' }}</dd>
        </dl>
    </div>
    <div class="card" style="margin-bottom:18px">
        <div class="alert-row">
            <div><h2 style="font-size:1.05rem;margin:0 0 4px">Présentation</h2>
                <p class="muted" style="margin:0;white-space:pre-line">{{ $infos->surmoi ?: 'Aucune présentation pour le moment.' }}</p></div>
            <a class="btn btn-sm btn-outline" href="{{ route('moncompte.surmoi') }}">Modifier</a>
        </div>
    </div>
    <div class="card">
        <div class="alert-row">
            <div><h2 style="font-size:1.05rem;margin:0 0 4px">Sécurité</h2><p class="muted" style="margin:0">Changez votre mot de passe.</p></div>
            <a class="btn btn-sm btn-outline" href="{{ route('mesSetting') }}">Mot de passe</a>
        </div>
    </div>
@endsection
