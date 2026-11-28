{{-- Groupe de cases à cocher en pastilles : $name, $label, $items (collection d'objets, ou tableau clé => libellé), $col.
     Liste longue (autorités contractantes : plus de 500) : champ de recherche, seules les pastilles cochées ou trouvées s'affichent. --}}
@if (count($items))
    @php($long = count($items) > 40)
    @php($coches = (array) old($name, $draft[$name] ?? []))
    <fieldset class="field" style="border:0;padding:0;margin:0" @if ($long) data-recherche-pastilles @endif>
        <legend style="font-weight:600;color:var(--ink);margin-bottom:8px">{{ $label }}</legend>
        @if ($long)
            <input class="input" type="search" placeholder="Tapez un nom ou un sigle (ex. SONEB, Mairie de Parakou, ministère de la santé)" style="margin-bottom:8px" autocomplete="off" data-filtre>
        @endif
        <div class="choices">
            @foreach ($items as $k => $item)
                @php($value = $col ? $item->id : $k)
                @php($coche = in_array($value, $coches, !$col ? true : false))
                <label class="choice" @if ($long && !$coche) hidden @endif><input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked($coche)><span>{{ $col ? $item->$col : $item }}@if ($col && !empty($item->abreviation) && $item->abreviation !== $item->$col) ({{ $item->abreviation }})@endif</span></label>
            @endforeach
        </div>
        @if ($long)<div class="hint" data-aide>Seules les autorités cochées s'affichent. Sans choix, toutes les autorités sont surveillées.</div>@endif
    </fieldset>
    @if ($long)
        @once
            <script>
                document.querySelectorAll('[data-recherche-pastilles]').forEach(function (box) {
                    var input = box.querySelector('[data-filtre]'), aide = box.querySelector('[data-aide]');
                    var norm = function (s) { return s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };
                    input.addEventListener('input', function () {
                        var q = norm(input.value.trim()), n = 0;
                        box.querySelectorAll('label.choice').forEach(function (l) {
                            var coche = l.querySelector('input').checked;
                            var ok = q.length >= 2 && n < 30 && norm(l.textContent).indexOf(q) !== -1;
                            if (ok) n++;
                            l.hidden = !(coche || ok);
                        });
                        aide.textContent = q.length < 2 ? 'Seules les autorités cochées s\'affichent. Sans choix, toutes les autorités sont surveillées.'
                            : (n ? n + (n >= 30 ? '+' : '') + ' résultat(s). Cochez les autorités à surveiller.' : 'Aucune autorité trouvée.');
                    });
                });
            </script>
        @endonce
    @endif
@endif
