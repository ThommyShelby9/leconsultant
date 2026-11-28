@extends('layouts.site')

@section('title', 'Appels d\'offres en cours — Le Consultant')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow" style="color:#fff">Marchés publics</span>
            <h1>Appels d'offres en cours</h1>
            <p>Les offres publiées au Journal officiel, dans La Nation, à l'ARMP et par les PRMP, classées par date limite.</p>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <form class="search-bar search-bar-5" action="{{ route('offre') }}" method="GET" role="search" style="box-shadow:var(--shadow)">
                <label class="sr-only" for="q">Mots-clés ou référence</label>
                <input class="input" id="q" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Mots-clés ou référence">
                <label class="sr-only" for="categ">Autorité contractante</label>
                <select class="input" id="categ" name="categ">
                    <option value="">Toutes les autorités</option>
                    @foreach ($ac as $item)
                        <option value="{{ $item->id }}" @selected(($filters['categ'] ?? '') == $item->id)>{{ $item->name }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="type">Type de marché</label>
                <select class="input" id="type" name="type">
                    <option value="">Tous les types</option>
                    @foreach ($types as $item)
                        <option value="{{ $item->id }}" @selected(($filters['type'] ?? '') == $item->id)>{{ $item->title }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="zone">Zone</label>
                <select class="input" id="zone" name="zone">
                    <option value="">Toutes les zones</option>
                    @foreach ($zones as $z)
                        <option value="{{ $z->id }}" @selected(($filters['zone'] ?? '') == $z->id)>{{ $z->nom }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">Filtrer</button>
            </form>

            @if ($locked)
                <div class="card center" style="margin-top:28px;padding:44px 24px">
                    <span class="eyebrow">Réservé aux abonnés</span>
                    <h2>Accédez à tous les appels d'offres</h2>
                    <p class="muted" style="max-width:560px;margin:0 auto 20px">La liste complète, les dossiers à télécharger et les alertes par e-mail sont inclus dans l'abonnement.
                        Les dernières offres restent visibles sur l'accueil.</p>
                    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
                        <a class="btn btn-red" href="{{ route('alerte') }}">Créer mon alerte</a>
                        @guest<a class="btn btn-outline" href="{{ route('login') }}">J'ai déjà un compte</a>@endguest
                    </div>
                </div>
            @else
                <p class="muted small" style="margin:18px 0">{{ $offres->total() }} offre{{ $offres->total() > 1 ? 's' : '' }} en cours{{ array_filter($filters) ? ' pour ces critères' : '' }}.
                    @if (array_filter($filters))<a href="{{ route('offre') }}">Effacer les filtres</a>@endif</p>

                @if ($offres->isEmpty())
                    <div class="card empty">Aucune offre en cours pour ces critères. <a href="{{ route('alerte') }}">Créez une alerte</a> : vous serez prévenu dès qu'une offre correspondra.</div>
                @else
                    <div class="grid-offers">
                        @foreach ($offres as $item)
                            @php($closing = \Carbon\Carbon::parse($item->dateExpiration))
                            <article class="card offer-card">
                                <div class="offer-top">
                                    <img class="offer-logo" src="{{ $item->logo ? asset($item->logo) : asset('default_offres.jpg') }}" alt="" loading="lazy">
                                    <div class="offer-org">{{ $item->autName }}</div>
                                </div>
                                <div class="badges">
                                    @if ($item->procedure)<span class="badge">{{ \App\Support\MarchesPublics::PROCEDURES[$item->procedure] ?? $item->procedure }}</span>@elseif ($item->typeTitle)<span class="badge">{{ $item->typeTitle }}</span>@endif
                                    @if ($item->portee === 'international')<span class="badge badge-amber">International</span>@endif
                                    @if ($closing->lte(now()->addDays(3)))<span class="badge badge-red">Clôture proche</span>@endif
                                </div>
                                <div class="offer-title" title="{{ $item->titre }}">{{ $item->titre }}</div>
                                <div class="dates">
                                    <span>Publiée <strong>{{ \Carbon\Carbon::parse($item->datePublication)->translatedFormat('d M Y') }}</strong></span>
                                    <span>Clôture <strong>{{ $closing->translatedFormat('d M Y') }}</strong></span>
                                </div>
                                <button class="btn btn-outline btn-block" type="button" data-dialog="offre-{{ $item->id }}">Détail</button>
                            </article>

                            <dialog class="sheet" id="offre-{{ $item->id }}" aria-labelledby="offre-{{ $item->id }}-t">
                                <button class="sheet-close" type="button" data-close aria-label="Fermer">&times;</button>
                                <div class="sheet-body">
                                    <div class="offer-org">{{ $item->autName }} · {{ $item->categTitle }}</div>
                                    <h3 id="offre-{{ $item->id }}-t" style="margin:6px 0 14px">{{ $item->titre }}</h3>
                                    <dl style="display:grid;grid-template-columns:max-content 1fr;gap:8px 16px;margin:0">
                                        <dt class="muted">Référence</dt><dd style="margin:0">{{ $item->reference }}</dd>
                                        <dt class="muted">Type</dt><dd style="margin:0">{{ $item->typeTitle ?: '—' }}</dd>
                                        @php($mp = \App\Support\MarchesPublics::class)
                                        @if ($item->nature)<dt class="muted">Nature</dt><dd style="margin:0">{{ $mp::NATURES[$item->nature] ?? $item->nature }}</dd>@endif
                                        @if ($item->procedure)<dt class="muted">Procédure</dt><dd style="margin:0">{{ $mp::PROCEDURES[$item->procedure] ?? $item->procedure }}{{ $item->portee ? ' · ' . ($mp::PORTEES[$item->portee] ?? '') : '' }}</dd>@endif
                                        @if ($item->financement)<dt class="muted">Financement</dt><dd style="margin:0">{{ $item->financement }}</dd>@endif
                                        @if ($item->montant_estime)<dt class="muted">Montant estimé</dt><dd style="margin:0">{{ number_format((int) $item->montant_estime, 0, ',', ' ') }} F CFA</dd>@endif
                                        @if ($item->caution)<dt class="muted">Caution</dt><dd style="margin:0">{{ $item->caution }}</dd>@endif
                                        @if ($item->prix_dossier)<dt class="muted">Prix du dossier</dt><dd style="margin:0">{{ number_format((int) $item->prix_dossier, 0, ',', ' ') }} F CFA</dd>@endif
                                        @if ($item->nb_lots)<dt class="muted">Lots</dt><dd style="margin:0;white-space:pre-line">{{ $item->nb_lots }} lot(s){{ $item->lots ? "\n" . $item->lots : '' }}</dd>@endif
                                        @if ($item->validite_offres)<dt class="muted">Validité des offres</dt><dd style="margin:0">{{ $item->validite_offres }} jours</dd>@endif
                                        @if ($item->reserve_mpme)<dt class="muted">MPME</dt><dd style="margin:0">Mesures en faveur des micro, petites et moyennes entreprises</dd>@endif
                                        @if ($item->lieu_consultation)<dt class="muted">Retrait du dossier</dt><dd style="margin:0;white-space:pre-line">{{ $item->lieu_consultation }}</dd>@endif
                                        <dt class="muted">Zone</dt><dd style="margin:0">{{ $item->zone ?: '—' }}</dd>
                                        <dt class="muted">Source</dt><dd style="margin:0">{{ $item->source ?: '—' }}</dd>
                                        <dt class="muted">Publiée le</dt><dd style="margin:0">{{ \Carbon\Carbon::parse($item->datePublication)->translatedFormat('d M Y') }}</dd>
                                        <dt class="muted">Clôture</dt><dd style="margin:0"><strong>{{ $closing->translatedFormat('d M Y') }}{{ $item->heure_limite ? ' à ' . $item->heure_limite : '' }}</strong></dd>
                                        <dt class="muted">Lieu de dépôt</dt><dd style="margin:0">{{ $item->lieu_depot ?: '—' }}</dd>
                                        <dt class="muted">Ouverture des plis</dt><dd style="margin:0">{{ $item->dateOuverture ? \Carbon\Carbon::parse($item->dateOuverture)->translatedFormat('d M Y') : '—' }}{{ $item->heureOuverture ? ' à ' . substr($item->heureOuverture, 0, 5) : '' }}</dd>
                                    </dl>
                                    @if ($item->fichier)
                                        <a class="btn btn-primary" style="margin-top:18px" href="{{ route('voirFichier', ['file' => basename($item->fichier)]) }}" target="_blank" rel="noopener">Télécharger le dossier (PDF)</a>
                                    @endif
                                </div>
                            </dialog>
                        @endforeach
                    </div>
                @endif

                {{ $offres->links('includes.pagination') }}
            @endif
        </div>
    </section>
@endsection
