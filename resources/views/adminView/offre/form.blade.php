@extends('layouts.admin')
@section('title', $offre ? 'Modifier l\'offre' : 'Publier une offre')
@section('content')
    <div class="page-title"><h1>{{ $offre ? 'Modifier l\'offre' : 'Publier une offre' }}</h1></div>
    @php($pf = $prefill ?? [])
    @php($sel = fn ($name, $value) => (string) old($name, $value !== '' && $value !== null ? $value : ($pf[$name] ?? '')))
    @isset($proposee)
        <div class="notice notice-info" style="margin-bottom:16px;max-width:980px">
            Offre collectée automatiquement ({{ $proposee->methode === 'ia' ? 'extraction par IA' : 'extraction sans IA' }}, confiance {{ $proposee->confiance }} %).
            Relisez chaque champ avant de publier. @if (!empty($pf['autorite_texte']) && empty($pf['autorite']))Autorité lue dans l'avis : « {{ $pf['autorite_texte'] }} » — choisissez-la ou <a href="{{ route('admin.ac.new') }}" target="_blank">créez-la</a>.@endif
            <a href="{{ route('admin.collecte.voir', $proposee->id) }}" target="_blank">Voir l'avis d'origine</a>@if ($proposee->fichier) · le PDF collecté sera joint automatiquement.@endif
        </div>
    @endisset
    <form class="form-card form-grid" method="POST" action="{{ $offre ? route('admin.offre.save.edit') : route('admin.offre.save') }}" enctype="multipart/form-data" style="max-width:980px">
        @csrf
        @if ($offre)<input type="hidden" name="id" value="{{ $offre->id }}">@endif
        @isset($proposee)<input type="hidden" name="proposee_id" value="{{ $proposee->id }}">@endisset
        @if (session('doublon'))
            @php($dbl = session('doublon'))
            <div class="notice notice-error" style="grid-column:1/-1">
                <strong>{{ $dbl['niveau'] === 'certain' ? 'Cette offre semble déjà publiée' : 'Une offre semblable est déjà publiée' }}</strong> ({{ $dbl['motif'] }}) :
                <a href="{{ route('admin.offre.see', $dbl['offre_id']) }}" target="_blank">« {{ \Illuminate\Support\Str::limit($dbl['titre'], 120) }} »</a>.
                <label class="check" style="margin-top:8px"><input type="checkbox" name="confirmer_doublon" value="1"> Ce n'est pas un doublon, publier quand même</label>
                <div class="hint">Le PDF éventuellement choisi doit être sélectionné à nouveau.</div>
            </div>
        @endif
        <div class="field"><label for="titre">Titre</label><textarea class="input" id="titre" name="titre" maxlength="255" required style="min-height:70px">{{ $sel('titre', $offre->titre ?? '') }}</textarea></div>
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="reference">Référence</label><input class="input" id="reference" name="reference" maxlength="60" value="{{ $sel('reference', $offre->reference ?? '') }}" required></div>
            <div class="field"><label for="autorite">Autorité contractante</label>
                <input class="input" type="search" id="autorite-filtre" placeholder="Rechercher par nom ou sigle (ex. SBEE, Mairie de Parakou)" style="margin-bottom:6px" autocomplete="off">
                <select class="input" id="autorite" name="autorite" required><option value="">Choisir…</option>
                    @foreach ($autorites->groupBy('categ_id') as $cat => $list)
                        <optgroup label="{{ $categories[$cat] ?? 'Sans catégorie' }}">@foreach ($list as $a)<option value="{{ $a->id }}" @selected($sel('autorite', $offre->ac_id ?? '') === (string) $a->id)>{{ $a->name }}{{ $a->abreviation && $a->abreviation !== $a->name ? ' (' . $a->abreviation . ')' : '' }}</option>@endforeach</optgroup>
                    @endforeach
                </select></div>
        </div>
        <div class="grid grid-3" style="gap:16px">
            <div class="field"><label for="domaineActivite">Domaine d'activité</label>
                <select class="input" id="domaineActivite" name="domaineActivite" required><option value="">Choisir…</option>@foreach ($domaines as $d)<option value="{{ $d->id }}" @selected($sel('domaineActivite', $offre->domaine_activity ?? '') === (string) $d->id)>{{ $d->title }}</option>@endforeach</select></div>
            <div class="field"><label for="zone">Zone</label>
                <select class="input" id="zone" name="zone"><option value="">Non précisée</option>
                    @foreach ($zones->where('type', 'departement') as $dep)
                        <optgroup label="{{ $dep->nom }}">
                            <option value="{{ $dep->id }}" @selected($sel('zone', $offre->localite_id ?? '') === (string) $dep->id)>{{ $dep->nom }} (tout le département)</option>
                            @foreach ($zones->where('parent_id', $dep->id) as $z)<option value="{{ $z->id }}" @selected($sel('zone', $offre->localite_id ?? '') === (string) $z->id)>{{ $z->nom }}</option>@endforeach
                        </optgroup>
                    @endforeach
                    @foreach ($zones->where('type', '!=', 'departement')->whereNull('parent_id') as $z)<option value="{{ $z->id }}" @selected($sel('zone', $offre->localite_id ?? '') === (string) $z->id)>{{ $z->nom }}</option>@endforeach
                </select></div>
            <div class="field"><label for="source">Source</label>
                <select class="input" id="source" name="source"><option value="">Non précisée</option>@foreach ($sources as $s)<option value="{{ $s->id }}" @selected($sel('source', $offre->source_id ?? '') === (string) $s->id)>{{ $s->title }}</option>@endforeach</select></div>
        </div>
        <div class="grid grid-3" style="gap:16px">
            <div class="field"><label for="nature">Nature du marché</label>
                <select class="input" id="nature" name="nature"><option value="">Non précisée</option>@foreach (\App\Support\MarchesPublics::NATURES as $k => $l)<option value="{{ $k }}" @selected($sel('nature', $offre->nature ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="field"><label for="procedure">Procédure</label>
                <select class="input" id="procedure" name="procedure"><option value="">Non précisée</option>@foreach (\App\Support\MarchesPublics::PROCEDURES as $k => $l)<option value="{{ $k }}" @selected($sel('procedure', $offre->procedure ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="field"><label for="portee">Portée</label>
                <select class="input" id="portee" name="portee"><option value="">Non précisée</option>@foreach (\App\Support\MarchesPublics::PORTEES as $k => $l)<option value="{{ $k }}" @selected($sel('portee', $offre->portee ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
        </div>
        <fieldset class="field" style="border:0;padding:0;margin:0"><legend style="font-weight:600;color:var(--ink);margin-bottom:8px">Types de marché</legend>
            <div class="choices">@foreach ($marches as $m)<label class="choice"><input type="checkbox" name="marche[]" value="{{ $m->id }}" @checked(in_array($m->id, old('marche', $marchesOffre)))><span>{{ $m->title }}</span></label>@endforeach</div>
        </fieldset>
        <div class="grid grid-2" style="gap:16px">
            <div class="field"><label for="depot">Lieu de dépôt</label><input class="input" id="depot" name="depot" value="{{ $sel('depot', $offre->lieu_depot ?? '') }}" required></div>
            <div class="field"><label for="service">Service émetteur <span class="muted">(facultatif)</span></label><input class="input" id="service" name="service" value="{{ $sel('service', $offre->service ?? '') }}"></div>
        </div>
        <div class="grid grid-3" style="gap:16px">
            <div class="field"><label for="dateExp">Date de clôture</label><input class="input" id="dateExp" name="dateExp" type="date" value="{{ $sel('dateExp', $offre->dateExpiration ?? '') }}" required></div>
            <div class="field"><label for="dateOuv">Ouverture des plis</label><input class="input" id="dateOuv" name="dateOuv" type="date" value="{{ $sel('dateOuv', $offre->dateOuverture ?? '') }}" required></div>
            <div class="field"><label for="heureOuv">Heure d'ouverture</label><input class="input" id="heureOuv" name="heureOuv" type="time" value="{{ $sel('heureOuv', isset($offre->heureOuverture) ? substr($offre->heureOuverture, 0, 5) : '') }}" required></div>
        </div>
        <details @if ($offre && ($offre->financement || $offre->caution || $offre->nb_lots || $offre->montant_estime)) open @endif style="border:1px solid var(--border);border-radius:12px;padding:14px 16px">
            <summary style="cursor:pointer;font-weight:700;color:var(--blue)">Autres mentions de l'avis (financement, caution, lots…)</summary>
            <div class="form-grid" style="margin-top:14px">
                <div class="grid grid-2" style="gap:16px">
                    <div class="field"><label for="financement">Source de financement</label><input class="input" id="financement" name="financement" maxlength="255" value="{{ $sel('financement', $offre->financement ?? '') }}" placeholder="Ex. : Budget national, gestion 2026"></div>
                    <div class="field"><label for="financement_type">Origine du financement</label>
                        <select class="input" id="financement_type" name="financement_type"><option value="">Non précisée</option>@foreach (\App\Support\MarchesPublics::FINANCEMENTS as $k => $l)<option value="{{ $k }}" @selected($sel('financement_type', $offre->financement_type ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
                </div>
                <div class="grid grid-3" style="gap:16px">
                    <div class="field"><label for="montant_estime">Montant estimé (F CFA)</label><input class="input" id="montant_estime" name="montant_estime" type="number" min="0" value="{{ $sel('montant_estime', $offre->montant_estime ?? '') }}"></div>
                    <div class="field"><label for="caution">Caution de soumission</label><input class="input" id="caution" name="caution" maxlength="255" value="{{ $sel('caution', $offre->caution ?? '') }}" placeholder="Ex. : 2 000 000 F CFA"></div>
                    <div class="field"><label for="prix_dossier">Prix du dossier (F CFA)</label><input class="input" id="prix_dossier" name="prix_dossier" type="number" min="0" value="{{ $sel('prix_dossier', $offre->prix_dossier ?? '') }}"></div>
                </div>
                <div class="grid grid-3" style="gap:16px">
                    <div class="field"><label for="heure_limite">Heure limite de dépôt</label><input class="input" id="heure_limite" name="heure_limite" type="time" value="{{ $sel('heure_limite', $offre->heure_limite ?? '') }}"></div>
                    <div class="field"><label for="validite_offres">Validité des offres (jours)</label><input class="input" id="validite_offres" name="validite_offres" type="number" min="1" value="{{ $sel('validite_offres', $offre->validite_offres ?? '') }}"></div>
                    <div class="field"><label for="nb_lots">Nombre de lots</label><input class="input" id="nb_lots" name="nb_lots" type="number" min="1" value="{{ $sel('nb_lots', $offre->nb_lots ?? '') }}"></div>
                </div>
                <div class="field"><label for="lots">Lots <span class="muted">(un par ligne)</span></label><textarea class="input" id="lots" name="lots" style="min-height:80px">{{ $sel('lots', $offre->lots ?? '') }}</textarea></div>
                <div class="field"><label for="lieu_consultation">Consultation et retrait du dossier</label><textarea class="input" id="lieu_consultation" name="lieu_consultation" style="min-height:70px">{{ $sel('lieu_consultation', $offre->lieu_consultation ?? '') }}</textarea></div>
                <div class="grid grid-2" style="gap:16px">
                    <div class="field"><label for="source_url">Lien de l'avis d'origine</label><input class="input" id="source_url" name="source_url" type="url" value="{{ $sel('source_url', $offre->source_url ?? '') }}"></div>
                    <label class="check" style="align-self:center"><input type="hidden" name="reserve_mpme" value="0"><input type="checkbox" name="reserve_mpme" value="1" @checked(old('reserve_mpme', $offre->reserve_mpme ?? ($pf['reserve_mpme'] ?? false)))> Mesures en faveur des MPME</label>
                </div>
            </div>
        </details>
        <div class="field"><label for="fichier">Dossier (PDF, 10 Mo maximum)</label><input class="input" id="fichier" name="fichier" type="file" accept="application/pdf" {{ $offre || isset($proposee) ? '' : 'required' }}>
            @if ($offre && $offre->fichier)<div class="hint">Un dossier est déjà joint ; choisissez un fichier seulement pour le remplacer.</div>@endif</div>
        <div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.offre.list') }}">Annuler</a><button class="btn btn-red" type="submit">{{ $offre ? 'Enregistrer' : 'Publier' }}</button></div>
        @unless ($offre)<p class="muted small" style="margin:0;text-align:right">Les alertes partent automatiquement dans les minutes qui suivent la publication.</p>@endunless
    </form>
    <script>
        // Filtre de la liste des autorités (plus de 500) : les options qui ne contiennent pas le texte saisi sont masquées.
        (function () {
            var f = document.getElementById('autorite-filtre'), sel = document.getElementById('autorite');
            if (!f || !sel) return;
            var norm = function (s) { return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
            f.addEventListener('input', function () {
                var q = norm(f.value.trim()), premier = null;
                sel.querySelectorAll('optgroup').forEach(function (g) {
                    var visibles = 0;
                    g.querySelectorAll('option').forEach(function (o) {
                        var ok = !q || norm(o.textContent).indexOf(q) !== -1;
                        o.hidden = !ok; if (ok) { visibles++; premier = premier || o; }
                    });
                    g.hidden = visibles === 0;
                });
                if (q && premier && (sel.selectedOptions[0] || {}).hidden !== false) sel.value = premier.value;
            });
        })();
    </script>
@endsection
