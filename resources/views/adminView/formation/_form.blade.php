@php($f = $formation)
<form class="form-card form-grid" method="POST" action="{{ $f ? route('admin.formation.edit.save') : route('admin.formation.save') }}" enctype="multipart/form-data" style="max-width:980px">
    @csrf @if ($f)<input type="hidden" name="id" value="{{ $f->id }}">@endif
    <div class="field"><label for="titre">Titre</label><input class="input" id="titre" name="titre" value="{{ old('titre', $f->titre ?? '') }}" required></div>
    <div class="grid grid-3" style="gap:16px">
        <div class="field"><label for="niveau">Niveau</label><input class="input" id="niveau" name="niveau" value="{{ old('niveau', $f->niveau ?? '') }}" placeholder="Débutant, Avancé…" required></div>
        <div class="field"><label for="dureeNbre">Durée</label><input class="input" id="dureeNbre" name="dureeNbre" type="number" min="1" max="24" value="{{ old('dureeNbre', $f->dureeNbre ?? 1) }}" required></div>
        <div class="field"><label for="dureeMode">Unité</label><select class="input" id="dureeMode" name="dureeMode">@foreach (['heures', 'jours', 'semaines', 'mois'] as $m)<option @selected(old('dureeMode', $f->dureeMode ?? 'jours') === $m)>{{ $m }}</option>@endforeach</select></div>
    </div>
    <div class="grid grid-3" style="gap:16px">
        <div class="field"><label for="firstDate">Date de début</label><input class="input" id="firstDate" name="firstDate" type="date" value="{{ old('firstDate', $f->firstDate ?? '') }}" required></div>
        <div class="field"><label for="firstTime">Heure</label><input class="input" id="firstTime" name="firstTime" type="time" value="{{ old('firstTime', $f->firstTime ?? '') }}" required></div>
        <div class="field"><label for="dateExpiration">Fin des inscriptions</label><input class="input" id="dateExpiration" name="dateExpiration" type="date" value="{{ old('dateExpiration', $f->dateExpiration ?? '') }}" required></div>
    </div>
    <div class="grid grid-3" style="gap:16px">
        <div class="field"><label for="lieu">Lieu</label><input class="input" id="lieu" name="lieu" value="{{ old('lieu', $f->lieu ?? '') }}" required></div>
        <div class="field"><label for="prix">Prix (F CFA)</label><input class="input" id="prix" name="prix" type="number" min="0" value="{{ old('prix', $f->prix ?? '') }}" required></div>
        <div class="field"><label for="nbrePlace">Places</label><input class="input" id="nbrePlace" name="nbrePlace" type="number" min="1" value="{{ old('nbrePlace', $f->nbrePlace ?? '') }}" required></div>
    </div>
    <div class="field"><label for="description">Présentation</label><textarea class="input" id="description" name="description" required>{{ old('description', $f->description ?? '') }}</textarea></div>
    <div class="field"><label for="contenu">Programme <span class="muted">(une ligne par point)</span></label><textarea class="input" id="contenu" name="contenu" required style="min-height:160px">{{ old('contenu', $f->contenu ?? '') }}</textarea></div>
    <div class="field"><label for="competence">Compétences visées <span class="muted">(facultatif, 255 caractères)</span></label><textarea class="input" id="competence" name="competence" maxlength="255">{{ old('competence', $f->competence ?? '') }}</textarea></div>
    <div class="grid grid-3" style="gap:16px">
        <div class="field"><label for="confName">Formateur</label><input class="input" id="confName" name="confName" value="{{ old('confName', $f->confName ?? '') }}" required></div>
        <div class="field"><label for="confPoste">Fonction <span class="muted">(facultatif)</span></label><input class="input" id="confPoste" name="confPoste" maxlength="100" value="{{ old('confPoste', $f->confPost ?? '') }}"></div>
        <div class="field"><label for="source">Organisateur</label><input class="input" id="source" name="source" value="{{ old('source', $f->source ?? 'Le Consultant') }}" required></div>
    </div>
    <div class="field"><label for="image">Image <span class="muted">(facultatif, 2 Mo)</span></label><input class="input" id="image" name="image" type="file" accept="image/*"></div>
    <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.formation.list') }}">Annuler</a><button class="btn btn-primary">Enregistrer</button></div>
</form>
