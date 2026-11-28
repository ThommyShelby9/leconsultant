@extends('layouts.site')

@section('title', 'Le Consultant — Tous les appels d\'offres du Bénin, par e-mail')

@section('content')
    {{-- Bandeau --}}
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <span class="eyebrow">Veille des marchés publics au Bénin</span>
                <h1>Tous les appels d'offres du Bénin, <span class="mark">dans votre boîte mail.</span></h1>
                <p class="lead">Dites-nous ce que vous cherchez : secteur, type de marché, autorité, zone. Dès qu'une offre correspond, vous la recevez par e-mail, avec son dossier.</p>
                <div class="actions">
                    <a class="btn btn-red" href="{{ route('alerte') }}">Créer mon alerte</a>
                    <a class="btn btn-ghost-light" href="{{ route('offre') }}">Voir les appels d'offres</a>
                </div>
                <div class="sources" aria-label="Nos sources">
                    <span>Journal officiel</span><span>La Nation</span><span>ARMP</span><span>PRMP</span>
                </div>
            </div>
            <div class="hero-photo" aria-hidden="true">
                <img src="{{ asset('assets/img/Photo%201.png') }}" alt="" width="420" height="443" fetchpriority="high">
            </div>
        </div>
    </section>

    {{-- Recherche --}}
    <section class="container" style="margin-top:-36px;position:relative;z-index:2">
        <form class="search-bar" action="{{ route('offre.recherche') }}" method="POST" role="search">
            @csrf
            <label class="sr-only" for="q">Mots-clés</label>
            <input class="input" id="q" name="search" type="search" placeholder="Mots-clés : travaux, fournitures, audit…">
            <label class="sr-only" for="categ">Autorité contractante</label>
            <select class="input" id="categ" name="categ">
                <option value="">Toutes les autorités</option>
                @foreach ($ac as $item)
                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="type">Type de marché</label>
            <select class="input" id="type" name="type">
                <option value="">Tous les types</option>
                @foreach ($types as $item)
                    <option value="{{ $item->id }}">{{ $item->title }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Rechercher</button>
        </form>
    </section>

    {{-- Dernières offres --}}
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">En ce moment</span>
                    <h2>Dernières offres ouvertes</h2>
                    <p>{{ $totalOffres }} appel{{ $totalOffres > 1 ? 's' : '' }} d'offres en cours, classés par date limite.</p>
                </div>
                <a class="btn btn-outline" href="{{ route('offre') }}">Tout voir</a>
            </div>

            @if ($offres->isEmpty())
                <div class="card empty">Aucune offre ouverte pour le moment. Créez une alerte : vous serez prévenu dès la prochaine publication.</div>
            @else
                <div class="grid grid-3">
                    @foreach ($offres as $item)
                        <article class="card offer reveal">
                            <div class="offer-top">
                                <img class="offer-logo" src="{{ $item->logo ? asset($item->logo) : asset('default_offres.jpg') }}" alt="" loading="lazy">
                                <div>
                                    <div class="offer-org">{{ $item->autName }}</div>
                                    @if ($item->typeTitle)<span class="badge">{{ $item->typeTitle }}</span>@endif
                                    @if (\Carbon\Carbon::parse($item->dateExpiration)->lte(now()->addDays(3)))<span class="badge badge-red">Clôture proche</span>@endif
                                </div>
                            </div>
                            <div class="offer-title">{{ Str::limit($item->titre, 110) }}</div>
                            <div class="offer-meta">
                                <span>Publiée le <strong>{{ \Carbon\Carbon::parse($item->datePublication)->translatedFormat('d M Y') }}</strong></span>
                                <span>Clôture <strong>{{ \Carbon\Carbon::parse($item->dateExpiration)->translatedFormat('d M Y') }}</strong></span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Fonctionnement --}}
    <section class="section" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Comment ça marche</span>
                    <h2>Votre veille des marchés, sans y passer vos journées</h2>
                </div>
            </div>
            <div class="grid grid-4 steps">
                <div class="step"><h3>Créez votre alerte</h3><p class="muted">Secteur, type de marché, autorité contractante, zone : vous choisissez ce qui vous intéresse.</p></div>
                <div class="step"><h3>Choisissez votre formule</h3><p class="muted">Un abonnement simple, payé en ligne par Mobile Money ou carte bancaire.</p></div>
                <div class="step"><h3>Recevez les offres</h3><p class="muted">Chaque offre qui correspond à votre alerte arrive par e-mail, dès sa publication.</p></div>
                <div class="step"><h3>Préparez votre réponse</h3><p class="muted">Dates limites, autorité, dossier à télécharger : tout est rassemblé dans votre espace.</p></div>
            </div>
        </div>
    </section>

    {{-- Tarifs --}}
    @if ($packs->isNotEmpty())
        <section class="section" id="tarifs">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Tarifs</span>
                        <h2>Deux formules, sans engagement</h2>
                        <p>Payez 1, 3, 6 ou 12 mois : jusqu'à 30 % de remise sur les longues durées. L'abonnement s'arrête de lui-même si vous ne le renouvelez pas.</p>
                    </div>
                </div>
                <div class="grid grid-2" style="max-width:860px">
                    @foreach ($packs as $pack)
                        <div class="card price-card {{ $pack->max_alertes === null ? 'featured' : '' }}">
                            <h3>{{ $pack->titre }}</h3>
                            <div class="price">{{ number_format((int) $pack->prix, 0, ',', ' ') }} F <small>/ mois</small></div>
                            <ul class="checklist">
                                <li>{{ $pack->max_alertes === null ? 'Alertes illimitées' : $pack->max_alertes . ' alertes' }} par e-mail</li>
                                <li>Accès à tous les appels d'offres en cours</li>
                                <li>Dossiers téléchargeables</li>
                                <li>−10 % sur 3 mois, −20 % sur 6 mois, −30 % sur 12 mois</li>
                            </ul>
                            <a class="btn {{ $pack->max_alertes === null ? 'btn-red' : 'btn-primary' }} btn-block" href="{{ route('alerte') }}">Commencer</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Appel final --}}
    <section class="section-sm">
        <div class="container">
            <div class="cta">
                <div>
                    <h2>Ne ratez plus une offre qui vous concerne.</h2>
                    <p>Créez votre alerte en deux minutes : nous surveillons les publications pour vous.</p>
                </div>
                <a class="btn btn-red" href="{{ route('alerte') }}">Créer mon alerte</a>
            </div>
        </div>
    </section>
@endsection
