@extends('layouts.admin')
@section('title', 'Offre collectée')
@section('content')
    <div class="page-title"><h1>Offre collectée</h1><a class="btn btn-outline" href="{{ route('admin.collecte.index', ['statut' => $p->statut]) }}">‹ Liste</a></div>
    <div class="grid grid-2" style="align-items:start">
        <div class="form-card" style="max-width:none">
            <h2 style="font-size:1.1rem">{{ $p->titre }}</h2>
            <p class="muted small">Source : {{ $p->source ?: '—' }} · {{ $p->methode === 'ia' ? 'extraction par IA' : 'extraction sans IA' }} · confiance {{ $p->confiance }} %
                @if ($p->url) · <a href="{{ $p->url }}" target="_blank" rel="noopener noreferrer">avis d'origine ↗</a>@endif</p>
            @if ($p->doublon_motif)
                <div class="notice notice-error">⚠ {{ $p->doublon_motif }} —
                    @if ($p->doublon_offre_id)<a href="{{ route('admin.offre.see', $p->doublon_offre_id) }}" target="_blank">voir l'offre en ligne</a>@elseif ($p->doublon_proposee_id)<a href="{{ route('admin.collecte.voir', $p->doublon_proposee_id) }}">voir l'autre proposition</a>@else<span>élément d'origine introuvable</span>@endif</div>
            @endif
            <dl class="summary">
                @if (!empty($d['modificatif']))<dt>Nature de l'avis</dt><dd>Addendum / rectificatif d'un avis déjà paru</dd>@endif
                @if (!empty($d['publication']))<dt>Paru dans</dt><dd>{{ $d['publication'] }}</dd>@endif
                @foreach (['reference' => 'Référence', 'autorite' => 'Autorité', 'procedure' => 'Procédure', 'nature' => 'Nature', 'portee' => 'Portée', 'financement' => 'Financement',
                           'date_limite' => 'Date limite', 'heure_limite' => 'Heure limite', 'date_ouverture' => 'Ouverture des plis', 'lieu_depot' => 'Lieu de dépôt',
                           'caution' => 'Caution', 'montant_estime' => 'Montant estimé', 'prix_dossier' => 'Prix du dossier', 'nb_lots' => 'Lots', 'validite_offres' => 'Validité (jours)', 'zone' => 'Zone'] as $k => $l)
                    @if (isset($d[$k]) && $d[$k] !== '')
                        <dt>{{ $l }}</dt><dd>{{ $k === 'procedure' ? (\App\Support\MarchesPublics::PROCEDURES[$d[$k]] ?? $d[$k]) : ($k === 'nature' ? (\App\Support\MarchesPublics::NATURES[$d[$k]] ?? $d[$k]) : $d[$k]) }}</dd>
                    @endif
                @endforeach
            </dl>
            @if ($p->statut === 'en_attente')
                <div class="toolbar" style="margin-top:18px">
                    @if (!empty($d['modificatif']) && $p->doublon_offre_id)
                        <form method="POST" action="{{ route('admin.collecte.appliquer', $p->id) }}" style="margin:0">@csrf
                            <button class="btn btn-red">Appliquer les nouvelles dates à l'offre en ligne</button></form>
                    @endif
                    <a class="btn {{ !empty($d['modificatif']) && $p->doublon_offre_id ? 'btn-outline' : 'btn-red' }}" href="{{ route('admin.offre.new', ['proposee' => $p->id]) }}">Préparer la publication</a>
                    <form class="toolbar" method="POST" action="{{ route('admin.collecte.rejeter', $p->id) }}" style="margin:0">@csrf
                        <input class="input" name="motif" placeholder="Motif du rejet (facultatif)" style="min-width:220px"><button class="btn btn-outline">Rejeter</button></form>
                </div>
            @endif
        </div>
        <div class="form-card" style="max-width:none">
            <h2 style="font-size:1rem">Texte de l'avis</h2>
            <div style="white-space:pre-wrap;font-size:.85rem;max-height:640px;overflow:auto;background:#fafaf8;border:1px solid var(--border);border-radius:10px;padding:12px">{{ $p->texte ?: 'Texte non conservé.' }}</div>
        </div>
    </div>
@endsection
