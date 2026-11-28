@extends('layouts.admin')
@section('title', 'Offre')
@section('content')
    <div class="page-title"><h1>Offre</h1><div style="display:flex;gap:8px"><a class="btn btn-outline" href="{{ route('admin.offre.list') }}">‹ Liste</a><a class="btn btn-primary" href="{{ route('admin.offre.edit', $offre->id) }}">Modifier</a></div></div>
    <div class="form-card" style="max-width:980px">
        <h2 style="font-size:1.25rem">{{ $offre->titre }}</h2>
        <dl class="summary" style="margin-top:14px">
            <dt>Référence</dt><dd>{{ $offre->reference }}</dd>
            <dt>Autorité</dt><dd>{{ $offre->autName }} ({{ $offre->categTitle }})</dd>
            <dt>Domaine</dt><dd>{{ $offre->domaine ?: '—' }}</dd>
            <dt>Types de marché</dt><dd>{{ $marches->implode(', ') ?: '—' }}</dd>
            <dt>Zone</dt><dd>{{ $offre->zone ?: '—' }}</dd>
            <dt>Source</dt><dd>{{ $offre->source ?: '—' }}</dd>
            <dt>Lieu de dépôt</dt><dd>{{ $offre->lieu_depot }}</dd>
            <dt>Publication</dt><dd>{{ \Carbon\Carbon::parse($offre->datePublication)->translatedFormat('d F Y') }}</dd>
            <dt>Clôture</dt><dd>{{ \Carbon\Carbon::parse($offre->dateExpiration)->translatedFormat('d F Y') }}</dd>
            <dt>Ouverture des plis</dt><dd>{{ \Carbon\Carbon::parse($offre->dateOuverture)->translatedFormat('d F Y') }} à {{ substr($offre->heureOuverture, 0, 5) }}</dd>
            <dt>Alertes</dt><dd>@if ($offre->alerted_at)Traitées le {{ \Carbon\Carbon::parse($offre->alerted_at)->translatedFormat('d M Y H:i') }} · {{ $envois }} client(s) prévenu(s)@else En attente d'envoi @endif</dd>
        </dl>
        @if ($offre->fichier)<a class="btn btn-outline" style="margin-top:18px" href="{{ route('admin.offre.fichier', $offre->id) }}" target="_blank" rel="noopener">Ouvrir le dossier PDF</a>@endif
    </div>
@endsection
