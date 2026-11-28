<form class="form-card form-grid" method="POST" action="{{ $service ? route('adminSite.services.edit.save') : route('adminSite.services.save') }}" enctype="multipart/form-data">
    @csrf @if ($service)<input type="hidden" name="id" value="{{ $service->id }}">@endif
    <div class="field"><label for="titre">Titre</label><input class="input" id="titre" name="titre" value="{{ old('titre', $service->titre ?? '') }}" required></div>
    <div class="field"><label for="description">Résumé</label><textarea class="input" id="description" name="description" required style="min-height:80px">{{ old('description', $service->description ?? '') }}</textarea></div>
    <div class="field"><label for="contenu">Détail</label><textarea class="input" id="contenu" name="contenu" required style="min-height:160px">{{ old('contenu', $service->contenu ?? '') }}</textarea></div>
    <div class="grid grid-2" style="gap:16px">
        <div class="field"><label for="statut">Affichage</label><select class="input" id="statut" name="statut"><option value="1" @selected(old('statut', $service->statut ?? 1) == 1)>Affiché</option><option value="0" @selected(old('statut', $service->statut ?? 1) == 0)>Masqué</option></select></div>
        <div class="field"><label for="fichier">Image <span class="muted">(facultatif)</span></label><input class="input" id="fichier" name="fichier" type="file" accept="image/*"></div>
    </div>
    <div class="form-actions"><a class="btn btn-outline" href="{{ route('adminSite.services.list') }}">Annuler</a><button class="btn btn-primary">Enregistrer</button></div>
</form>
