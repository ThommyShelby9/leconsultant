{{-- Directions d'une autorité + ajout rapide. --}}
@if ($autoriteId)
<form class="form-card toolbar" method="POST" action="{{ route('admin.direction.new.save') }}" style="max-width:none;margin-bottom:16px">
    @csrf <input type="hidden" name="type_page" value="nodirect"><input type="hidden" name="idAuto" value="{{ $autoriteId }}">
    <input class="input" name="nom" maxlength="60" placeholder="Nouvelle direction ou service" required style="flex:1;min-width:240px">
    <input class="input" name="abrev" maxlength="8" placeholder="Abréviation" required style="width:140px">
    <button class="btn btn-primary btn-sm">Ajouter</button>
</form>
@endif
<div class="table-wrap"><table class="table">
    <thead><tr><th>Direction / service</th><th>Abréviation</th><th></th></tr></thead>
    <tbody>@forelse ($directions as $d)
        <tr><td>{{ $d->name }}</td><td>{{ $d->abreviation }}</td><td><a class="btn btn-outline btn-sm" href="{{ route('admin.direction.edit', $d->id) }}">Modifier</a></td></tr>
    @empty<tr><td colspan="3" class="empty">Aucune direction.</td></tr>@endforelse</tbody>
</table></div>
