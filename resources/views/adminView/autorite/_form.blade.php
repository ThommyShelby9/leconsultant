{{-- Formulaire d'autorité : $autorite (null en création). --}}
<form class="form-card form-grid" method="POST" action="{{ $autorite ? route('admin.ac.edit.save') : route('admin.ac.add') }}" enctype="multipart/form-data">
    @csrf
    @if ($autorite)<input type="hidden" name="id" value="{{ $autorite->id }}">@endif
    <div class="grid grid-2" style="gap:16px">
        <div class="field"><label for="nom">Nom</label><input class="input" id="nom" name="nom" value="{{ old('nom', $autorite->name ?? '') }}" required></div>
        <div class="field"><label for="abrev">Abréviation</label><input class="input" id="abrev" name="abrev" value="{{ old('abrev', $autorite->abreviation ?? '') }}" required></div>
    </div>
    <div class="field"><label for="categorie">Catégorie</label>
        <select class="input" id="categorie" name="categorie" required><option value="">Choisir…</option>
            @foreach ($les_categories as $c)<option value="{{ $c->id }}" @selected((string) old('categorie', $autorite->categ_id ?? '') === (string) $c->id)>{{ $c->title }}</option>@endforeach</select></div>
    <div class="grid grid-3" style="gap:16px">
        <div class="field"><label for="localisation">Localisation</label><input class="input" id="localisation" name="localisation" value="{{ old('localisation', $autorite->localisation ?? '') }}" required></div>
        <div class="field"><label for="contact">Téléphone</label><input class="input" id="contact" name="contact" inputmode="numeric" value="{{ old('contact', $autorite->contact ?? '') }}" required></div>
        <div class="field"><label for="email">E-mail <span class="muted">(facultatif)</span></label><input class="input" id="email" name="email" type="email" value="{{ old('email', $autorite->email ?? '') }}"></div>
    </div>
    <div class="field"><label for="photo">Logo <span class="muted">(facultatif)</span></label><input class="input" id="photo" name="photo" type="file" accept="image/*"></div>
    <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.ac.list') }}">Annuler</a><button class="btn btn-primary">Enregistrer</button></div>
</form>
