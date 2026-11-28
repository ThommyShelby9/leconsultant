@extends('layouts.admin')
@section('title', 'Sources de collecte')
@section('content')
    <div class="page-title"><h1>Sources de collecte</h1><a class="btn btn-outline" href="{{ route('admin.collecte.index') }}">Offres collectées</a></div>
    <p class="muted">Pages, flux RSS ou PDF publiant des avis. « Sans IA » lit les avis par le vocabulaire du code des marchés ; « Avec IA » confie l'extraction à Claude ; « Mixte » n'appelle l'IA que si la lecture sans IA est incomplète.</p>
    <form class="form-card form-grid" method="POST" action="{{ route('admin.collecte.sources.save') }}" style="max-width:none;margin-bottom:18px">
        @csrf
        <div class="grid grid-3" style="gap:14px">
            <div class="field"><label for="nom">Nom</label><input class="input" id="nom" name="nom" required placeholder="Ex. : Portail des marchés publics"></div>
            <div class="field" style="grid-column:span 2"><label for="url">Adresse</label><input class="input" id="url" name="url" type="url" required placeholder="https://…"></div>
        </div>
        <div class="grid grid-4" style="gap:14px">
            <div class="field"><label for="type">Type</label><select class="input" id="type" name="type"><option value="html">Page web</option><option value="rss">Flux RSS</option><option value="pdf">PDF unique</option><option value="api_mpbj">Portail des marchés publics (API)</option><option value="wp_json">WordPress (wp-json)</option></select></div>
            <div class="field"><label for="methode">Méthode</label><select class="input" id="methode" name="methode"><option value="parseur">Sans IA — lecture et OCR (recommandé)</option><option value="mixte">Mixte — IA si l'objet ou la date manque</option><option value="ia">Avec IA — chaque avis (coûteux)</option></select></div>
            <div class="field"><label for="selecteur">Sélecteur CSS <span class="muted">(facultatif)</span></label><input class="input" id="selecteur" name="selecteur" placeholder="Ex. : .liste-avis a"></div>
            <div class="field"><label for="motif_lien">Filtre d'adresse <span class="muted">(facultatif)</span></label><input class="input" id="motif_lien" name="motif_lien" placeholder="Ex. : /avis/"></div>
        </div>
        <div class="form-actions"><button class="btn btn-primary">Ajouter la source</button></div>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Source</th><th>Méthode</th><th>Dernier passage</th><th>Statut</th><th></th></tr></thead>
        <tbody>@forelse ($sources as $s)
            <tr>
                <td><strong>{{ $s->nom }}</strong><div class="muted small" style="word-break:break-all">{{ $s->url }}</div>
                    @if ($s->derniere_erreur)<div class="small" style="color:var(--red-strong)">{{ \Illuminate\Support\Str::limit($s->derniere_erreur, 160) }}</div>@endif</td>
                <td class="small">{{ ['parseur' => 'Sans IA (OCR)', 'ia' => 'Avec IA', 'mixte' => 'Mixte'][$s->methode] ?? $s->methode }} · {{ strtoupper($s->type) }}</td>
                <td class="small">{{ $s->dernier_passage ? \Carbon\Carbon::parse($s->dernier_passage)->translatedFormat('d M H:i') . ' · ' . $s->derniers_trouves . ' nouvelle(s)' : 'Jamais' }}</td>
                <td>@if ($s->actif)<span class="badge badge-green">Active</span>@else<span class="badge badge-gray">En pause</span>@endif</td>
                <td><div class="row-actions">
                    <form method="POST" action="{{ route('admin.collecte.sources.lancer', $s->id) }}">@csrf<button class="btn btn-outline btn-sm">Lancer maintenant</button></form>
                    <form method="POST" action="{{ route('admin.collecte.sources.toggle', $s->id) }}">@csrf<button class="btn btn-sm">{{ $s->actif ? 'Pause' : 'Activer' }}</button></form>
                </div></td>
            </tr>
        @empty<tr><td colspan="5" class="empty">Aucune source. Ajoutez les sites que vous m'enverrez.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
