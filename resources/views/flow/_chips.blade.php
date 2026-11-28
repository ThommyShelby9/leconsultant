{{-- Groupe de cases à cocher en pastilles : $name, $label, $items (collection d'objets, ou tableau clé => libellé), $col. --}}
@if (count($items))
    <fieldset class="field" style="border:0;padding:0;margin:0">
        <legend style="font-weight:600;color:var(--ink);margin-bottom:8px">{{ $label }}</legend>
        <div class="choices">
            @foreach ($items as $k => $item)
                @php($value = $col ? $item->id : $k)
                <label class="choice"><input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array($value, (array) old($name, $draft[$name] ?? []), !$col ? true : false))><span>{{ $col ? $item->$col : $item }}</span></label>
            @endforeach
        </div>
    </fieldset>
@endif
