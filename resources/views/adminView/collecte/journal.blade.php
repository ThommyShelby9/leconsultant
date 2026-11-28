@extends('layouts.admin')
@section('title', 'Lire un journal')
@section('content')
    <div class="page-title"><h1>Lire un journal</h1><a class="btn btn-outline" href="{{ route('admin.collecte.index') }}">Offres collectées</a></div>
    <p class="muted">Photographiez ou scannez les pages d'annonces (La Nation, journal des marchés publics, affiches…). Le texte est lu par reconnaissance
        de caractères, chaque avis de la page est découpé, analysé, comparé aux offres déjà en ligne, puis placé dans « Offres collectées » pour votre approbation.
        Un addendum ou un rectificatif est rapproché de l'offre d'origine pour en mettre les dates à jour.</p>
    @unless ($ocr)<div class="notice notice-error" style="margin-bottom:16px">La reconnaissance de caractères (Tesseract) n'est pas installée sur ce serveur.</div>@endunless
    <form class="form-card form-grid" method="POST" action="{{ route('admin.collecte.journal.lire') }}" enctype="multipart/form-data" style="max-width:760px"
          onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Lecture en cours… (environ 10 s par page)'">
        @csrf
        <div class="field"><label for="publication">Journal et date de parution</label>
            <input class="input" id="publication" name="publication" maxlength="160" required placeholder="Ex. : La Nation n° 9125 du 26 novembre 2026" value="{{ old('publication') }}"></div>
        <div class="field"><label for="pages">Pages (photos JPG/PNG ou PDF scanné, 8 fichiers et 15 Mo par fichier au maximum)</label>
            <input class="input" id="pages" name="pages[]" type="file" multiple required accept="image/jpeg,image/png,image/webp,image/tiff,application/pdf">
            <div class="hint">Conseil : page bien à plat, sans ombre, cadrée sur les annonces. Une page à l'envers est lue quand même.</div></div>
        @if ($ia)
            <label class="check"><input type="checkbox" name="ia" value="1" @checked(old('ia'))> Compléter avec l'IA un avis dont la lecture n'a trouvé ni l'objet ni la date limite (consomme du crédit Claude)</label>
        @endif
        <div class="form-actions"><button class="btn btn-red" type="submit">Lire les pages</button></div>
    </form>
    @if ($derniers->count())
        <h2 style="font-size:1.05rem;margin-top:28px">Derniers avis lus dans les journaux</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Avis</th><th>Lu le</th><th>Statut</th><th></th></tr></thead>
            <tbody>@foreach ($derniers as $r)
                <tr><td style="max-width:520px">{{ \Illuminate\Support\Str::limit($r->titre, 120) }}
                        @if ($r->doublon_motif)<div class="small" style="color:var(--red-strong)">⚠ {{ $r->doublon_motif }}</div>@endif</td>
                    <td class="small">{{ \Carbon\Carbon::parse($r->created_at)->translatedFormat('d M H:i') }}</td>
                    <td><span class="badge {{ ['en_attente' => 'badge-amber', 'approuvee' => 'badge-green'][$r->statut] ?? 'badge-red' }}">{{ ['en_attente' => 'À approuver', 'approuvee' => 'Traité', 'rejetee' => 'Rejeté', 'doublon' => 'Doublon'][$r->statut] ?? $r->statut }}</span></td>
                    <td><a class="btn btn-outline btn-sm" href="{{ route('admin.collecte.voir', $r->id) }}">Voir</a></td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
@endsection
