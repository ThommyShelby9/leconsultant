@extends('layouts.site')
@section('title', 'Créer une alerte — Le Consultant')
@section('content')
<section class="section" style="padding-top:40px">
    <div class="container" style="max-width:880px">
        @include('flow.steps')
        <div class="card" style="padding:32px">
            <h1 style="font-size:1.7rem">Que voulez-vous surveiller ?</h1>
            <p class="muted">Choisissez vos critères. Laissez une rubrique vide pour tout recevoir. Vous pourrez créer d'autres alertes plus tard.</p>
            @if ($errors->any())<div class="notice notice-error" style="margin:14px 0">{{ $errors->first() }}</div>@endif
            <form class="form-grid" method="POST" action="{{ route('alerte.flow.save') }}" style="margin-top:18px">
                @csrf
                <div class="field">
                    <label for="nom">Nom de l'alerte <span class="muted">(facultatif)</span></label>
                    <input class="input" id="nom" name="nom" maxlength="80" value="{{ old('nom', $draft['nom'] ?? '') }}" placeholder="Ex. : Travaux à Cotonou">
                </div>

                <div class="field">
                    <label for="mots_cles">Mots-clés <span class="muted">(facultatif)</span></label>
                    <input class="input" id="mots_cles" name="mots_cles" maxlength="255" value="{{ old('mots_cles', $draft['mots_cles'] ?? '') }}" placeholder="Ex. : forage, informatique, réhabilitation">
                    <div class="hint">Séparez les mots par des virgules : vous recevez les offres dont le titre contient au moins l'un d'eux.</div>
                </div>

                @foreach ([['domaines', 'Domaines d\'activité', $domaines, 'title'], ['marches', 'Types de marché', $marches, 'title'], ['zones', 'Zones', $zones, 'nom'], ['ac', 'Autorités contractantes', $autorites, 'name'], ['sources', 'Sources', $sources, 'title']] as [$name, $label, $items, $col])
                    @if ($items->isNotEmpty())
                        <fieldset class="field" style="border:0;padding:0;margin:0">
                            <legend style="font-weight:600;color:var(--ink);margin-bottom:8px">{{ $label }}</legend>
                            <div class="choices">
                                @foreach ($items as $item)
                                    <label class="choice"><input type="checkbox" name="{{ $name }}[]" value="{{ $item->id }}" @checked(in_array($item->id, old($name, $draft[$name] ?? [])))><span>{{ $item->$col }}</span></label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                @endforeach

                <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:8px">
                    <button class="btn btn-red" type="submit">{{ auth()->check() ? 'Enregistrer l\'alerte' : 'Continuer' }}</button>
                </div>
            </form>
        </div>
        @guest<p class="muted small center" style="margin-top:16px">Déjà client ? <a href="{{ route('login') }}">Connectez-vous</a> pour gérer vos alertes.</p>@endguest
    </div>
</section>
@endsection
