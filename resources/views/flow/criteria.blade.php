@extends('layouts.site')
@section('title', 'Créer une alerte — Le Consultant')
@section('content')
<section class="section" style="padding-top:40px">
    <div class="container" style="max-width:880px">
        {{-- Abonné connecté : pas de parcours d'achat, l'alerte est enregistrée directement. --}}
        @php($abonne = auth()->check() ? \App\Support\Tarifs::courant(auth()->id()) : null)
        @if ($abonne)
            <p style="margin:0 0 14px"><a href="{{ route('mes-alertes') }}">‹ Mes alertes</a></p>
        @else
            @include('flow.steps')
        @endif
        <div class="card" style="padding:32px">
            <h1 style="font-size:1.7rem">{{ $abonne ? 'Nouvelle alerte' : 'Que voulez-vous surveiller ?' }}</h1>
            <p class="muted">Choisissez vos critères. Laissez une rubrique vide pour tout recevoir.
                {{ $abonne ? 'L\'alerte est active dès son enregistrement (formule ' . $abonne->titre . ').' : 'Vous pourrez créer d\'autres alertes plus tard.' }}</p>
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

                @include('flow._chips', ['name' => 'natures', 'label' => 'Nature du marché', 'items' => $natures, 'col' => null])
                @include('flow._select', ['name' => 'domaines', 'label' => 'Secteurs d\'activité', 'placeholder' => 'Rechercher un secteur (ex. : BTP, informatique, santé)', 'groups' => $listes['domaines']])
                @include('flow._select', ['name' => 'zones', 'label' => 'Zones', 'placeholder' => 'Rechercher un département ou une commune', 'groups' => $listes['zones'],
                    'aide' => 'Un département couvre toutes ses communes.'])

                <details @if (array_filter(array_intersect_key($draft, array_flip(['procedures', 'marches', 'ac', 'portees', 'financements', 'sources', 'montant_min', 'mpme_seulement'])))) open @endif style="border:1px solid var(--border);border-radius:12px;padding:14px 16px">
                    <summary style="cursor:pointer;font-weight:700;color:var(--blue)">Critères avancés (procédure, autorité, financement, montant…)</summary>
                    <div class="form-grid" style="margin-top:16px">
                        @include('flow._select', ['name' => 'procedures', 'label' => 'Procédure de passation', 'placeholder' => 'Rechercher une procédure (ex. : demande de cotation)', 'groups' => $listes['procedures']])
                        @include('flow._select', ['name' => 'ac', 'label' => 'Autorités contractantes', 'placeholder' => 'Rechercher par nom ou sigle (ex. : SONEB, Mairie de Parakou)', 'groups' => $listes['ac']])
                        @include('flow._chips', ['name' => 'portees', 'label' => 'Portée', 'items' => $portees, 'col' => null])
                        @include('flow._chips', ['name' => 'financements', 'label' => 'Financement', 'items' => $financements, 'col' => null])
                        @include('flow._select', ['name' => 'sources', 'label' => 'Sources', 'placeholder' => 'Rechercher une source (ex. : portail national, SBEE)', 'groups' => $listes['sources']])
                        <div class="grid grid-2" style="gap:16px">
                            <div class="field"><label for="montant_min">Montant estimé minimum (F CFA)</label>
                                <input class="input" id="montant_min" name="montant_min" type="number" min="0" step="1000000" value="{{ old('montant_min', $draft['montant_min'] ?? '') }}" placeholder="Ex. : 50000000">
                                <div class="hint">Les offres qui ne publient pas de montant restent incluses.</div></div>
                            <label class="check" style="align-self:center"><input type="checkbox" name="mpme_seulement" value="1" @checked(old('mpme_seulement', $draft['mpme_seulement'] ?? false))> Seulement les marchés avec mesures en faveur des MPME</label>
                        </div>
                    </div>
                </details>

                <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:8px">
                    <button class="btn btn-red" type="submit">{{ auth()->check() ? 'Enregistrer l\'alerte' : 'Continuer' }}</button>
                </div>
            </form>
        </div>
        @guest<p class="muted small center" style="margin-top:16px">Déjà client ? <a href="{{ route('login') }}">Connectez-vous</a> pour gérer vos alertes.</p>@endguest
    </div>
</section>
@endsection
