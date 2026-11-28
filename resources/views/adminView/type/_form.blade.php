<form class="form-card form-grid" method="POST" action="{{ $type ? route('admin.type.save.edit') : route('admin.type.save') }}" style="max-width:560px">
    @csrf @if ($type)<input type="hidden" name="id" value="{{ $type->id }}">@endif
    <div class="field"><label for="titre">Intitulé</label><input class="input" id="titre" name="titre" value="{{ old('titre', $type->title ?? '') }}" required></div>
    <div class="field"><label for="useFor">Référentiel</label>
        <select class="input" id="useFor" name="useFor" required>@foreach (['activite' => 'Domaine d\'activité', 'marche' => 'Type de marché', 'source' => 'Source'] as $k => $l)<option value="{{ $k }}" @selected(old('useFor', $type->useFor ?? request('useFor')) === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.type.list') }}">Annuler</a><button class="btn btn-primary">Enregistrer</button></div>
</form>
