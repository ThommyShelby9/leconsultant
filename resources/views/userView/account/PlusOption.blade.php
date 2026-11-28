@extends('layouts.account')
@section('title', ($action === 'photo' ? 'Photo' : 'Présentation') . ' — Le Consultant')
@section('account')
    <div class="page-title"><h1>{{ $action === 'photo' ? 'Photo ou logo' : 'Présentation' }}</h1></div>
    <div class="card" style="max-width:600px">
        @if ($errors->any())<div class="notice notice-error" style="margin-bottom:16px">{{ $errors->first() }}</div>@endif
        @if ($action === 'photo')
            <form class="form-grid" method="POST" action="{{ route('moncompte.photo.save') }}" enctype="multipart/form-data">
                @csrf
                <div class="field"><label for="maphoto">Image (JPEG ou PNG, 1 Mo maximum)</label><input class="input" id="maphoto" name="maphoto" type="file" accept="image/jpeg,image/png" required></div>
                <div style="display:flex;gap:12px;justify-content:space-between;flex-wrap:wrap">
                    <a class="btn btn-sm" style="color:var(--red-strong)" href="{{ route('moncompte.photo.delete') }}">Retirer la photo actuelle</a>
                    <button class="btn btn-primary" type="submit">Enregistrer</button>
                </div>
            </form>
        @else
            <form class="form-grid" method="POST" action="{{ route('moncompte.surMoi.save') }}">
                @csrf
                <div class="field"><label for="surmoi">Quelques mots sur vous ou votre entreprise (500 caractères maximum)</label>
                    <textarea class="input" id="surmoi" name="surmoi" maxlength="500" required>{{ old('surmoi', auth()->user()->surmoi) }}</textarea></div>
                <div style="display:flex;gap:12px;justify-content:flex-end">
                    <a class="btn btn-outline" href="{{ route('moncompte') }}">Annuler</a>
                    <button class="btn btn-primary" type="submit">Enregistrer</button>
                </div>
            </form>
        @endif
    </div>
@endsection
