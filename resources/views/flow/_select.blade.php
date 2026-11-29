{{-- Liste à choix multiples avec recherche (améliorée par public/js/site.js ; sans JavaScript : liste multiple native).
     $name, $label, $placeholder, $groups = [libellé de groupe|null => [valeur => libellé]], $aide (facultatif). --}}
@php($selection = array_map('strval', (array) old($name, $draft[$name] ?? [])))
<div class="field">
    <label for="sel-{{ $name }}">{{ $label }}</label>
    <select class="input" id="sel-{{ $name }}" name="{{ $name }}[]" multiple size="6" data-recherche data-placeholder="{{ $placeholder }}">
        @foreach ($groups as $groupe => $options)
            @if ($groupe !== '' && $groupe !== null)<optgroup label="{{ $groupe }}">@endif
            @foreach ($options as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(in_array((string) $valeur, $selection, true))>{{ $libelle }}</option>
            @endforeach
            @if ($groupe !== '' && $groupe !== null)</optgroup>@endif
        @endforeach
    </select>
    @isset($aide)<div class="hint">{{ $aide }}</div>@endisset
</div>
