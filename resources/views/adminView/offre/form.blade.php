@extends('layouts.admin')
@section('title', $offre ? 'Modifier l\'offre' : 'Publier une offre')
@section('content')
    <div class="page-title"><h1>{{ $offre ? 'Modifier l\'offre' : 'Publier une offre' }}</h1></div>
    @php($sel = fn ($name, $value) => (string) old($name, $value) )
    <form class="form-card form-grid" method="POST" action="{{ $offre ? route('admin.offre.save.edit') : route('admin.offre.save') }}" enctype="multipart/form-data" style="max-width:980px">
        @csrf
        @if ($offre)<input type="hidden" name="id" value="{{ $offre->id }}">@endif
        <div class="field"><label for="titre">Titre</label><textarea class="input" id="titre" name="titre" maxlength="255" required style="min-height:70px">{{ old('titre', $offre->titre ?? '') }}</textarea></div>
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="reference">Référence</label><input class="input" id="reference" name="reference" maxlength="60" value="{{ old('reference', $offre->reference ?? '') }}" required></div>
            <div class="field"><label for="autorite">Autorité contractante</label>
                <select class="input" id="autorite" name="autorite" required><option value="">Choisir…</option>
                    @foreach ($autorites->groupBy('categ_id') as $cat => $list)
                        <optgroup label="{{ $categories[$cat] ?? 'Sans catégorie' }}">@foreach ($list as $a)<option value="{{ $a->id }}" @selected($sel('autorite', $offre->ac_id ?? '') === (string) $a->id)>{{ $a->name }}</option>@endforeach</optgroup>
                    @endforeach
                </select></div>
        </div>
        <div class="grid grid-3" style="gap:16px">
            <div class="field"><label for="domaineActivite">Domaine d'activité</label>
                <select class="input" id="domaineActivite" name="domaineActivite" required><option value="">Choisir…</option>@foreach ($domaines as $d)<option value="{{ $d->id }}" @selected($sel('domaineActivite', $offre->domaine_activity ?? '') === (string) $d->id)>{{ $d->title }}</option>@endforeach</select></div>
            <div class="field"><label for="zone">Zone</label>
                <select class="input" id="zone" name="zone"><option value="">Non précisée</option>@foreach ($zones as $z)<option value="{{ $z->id }}" @selected($sel('zone', $offre->localite_id ?? '') === (string) $z->id)>{{ $z->nom }}</option>@endforeach</select></div>
            <div class="field"><label for="source">Source</label>
                <select class="input" id="source" name="source"><option value="">Non précisée</option>@foreach ($sources as $s)<option value="{{ $s->id }}" @selected($sel('source', $offre->source_id ?? '') === (string) $s->id)>{{ $s->title }}</option>@endforeach</select></div>
        </div>
        <fieldset class="field" style="border:0;padding:0;margin:0"><legend style="font-weight:600;color:var(--ink);margin-bottom:8px">Types de marché</legend>
            <div class="choices">@foreach ($marches as $m)<label class="choice"><input type="checkbox" name="marche[]" value="{{ $m->id }}" @checked(in_array($m->id, old('marche', $marchesOffre)))><span>{{ $m->title }}</span></label>@endforeach</div>
        </fieldset>
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="depot">Lieu de dépôt</label><input class="input" id="depot" name="depot" value="{{ old('depot', $offre->lieu_depot ?? '') }}" required></div>
            <div class="field"><label for="service">Service émetteur <span class="muted">(facultatif)</span></label><input class="input" id="service" name="service" value="{{ old('service', $offre->service ?? '') }}"></div>
        </div>
        <div class="grid grid-3" style="gap:16px">
            <div class="field"><label for="dateExp">Date de clôture</label><input class="input" id="dateExp" name="dateExp" type="date" value="{{ old('dateExp', $offre->dateExpiration ?? '') }}" required></div>
            <div class="field"><label for="dateOuv">Ouverture des plis</label><input class="input" id="dateOuv" name="dateOuv" type="date" value="{{ old('dateOuv', $offre->dateOuverture ?? '') }}" required></div>
            <div class="field"><label for="heureOuv">Heure d'ouverture</label><input class="input" id="heureOuv" name="heureOuv" type="time" value="{{ old('heureOuv', isset($offre->heureOuverture) ? substr($offre->heureOuverture, 0, 5) : '') }}" required></div>
        </div>
        <div class="field"><label for="fichier">Dossier (PDF, 10 Mo maximum)</label><input class="input" id="fichier" name="fichier" type="file" accept="application/pdf" {{ $offre ? '' : 'required' }}>
            @if ($offre && $offre->fichier)<div class="hint">Un dossier est déjà joint ; choisissez un fichier seulement pour le remplacer.</div>@endif</div>
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.offre.list') }}">Annuler</a><button class="btn btn-red" type="submit">{{ $offre ? 'Enregistrer' : 'Publier' }}</button></div>
        @unless ($offre)<p class="muted small" style="margin:0;text-align:right">Les alertes partent automatiquement dans les minutes qui suivent la publication.</p>@endunless
    </form>
@endsection
