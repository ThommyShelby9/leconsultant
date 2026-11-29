<!DOCTYPE html>
<html lang="fr" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Le Consultant — Appels d\'offres au Bénin')</title>
    <meta name="description" content="@yield('description', 'Les appels d\'offres publics du Bénin, chaque jour, avec une alerte par e-mail dès qu\'une offre correspond à vos critères.')">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <script>document.documentElement.className = 'js';</script>
    @stack('head')
</head>
<body class="@yield('body_class')">
    @include('includes.flash')

    <header class="site-header">
        <div class="container">
            <a class="brand" href="{{ route('welcome') }}" aria-label="Le Consultant, accueil">
                <img src="{{ asset('assets/img/logo-leconsultant.png') }}" alt="Le Consultant">
            </a>
            <button class="nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Ouvrir le menu">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <nav class="nav" id="site-nav" aria-label="Navigation principale">
                <a href="{{ route('offre') }}" @class(['active' => request()->routeIs('offre')])>Appels d'offres</a>
                <a href="{{ route('pageFormation') }}" @class(['active' => request()->routeIs('pageFormation', 'formation.item')])>Formations</a>
                <a href="{{ route('pageService') }}" @class(['active' => request()->routeIs('pageService')])>Services</a>
                @auth
                    <a href="{{ route('moncompte') }}">Mon compte</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('alerte') }}">Mes alertes</a>
                @else
                    <a href="{{ route('login') }}">Se connecter</a>
                    <a class="btn btn-red btn-sm" href="{{ route('alerte') }}">Créer une alerte</a>
                @endauth
            </nav>
        </div>
    </header>

    @include('includes.renouvellement')

    <main id="contenu">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <span class="footer-logo"><img src="{{ asset('assets/img/logo-leconsultant-blanc.png') }}" alt="Le Consultant"></span>
                    <p style="margin-top:14px;max-width:360px">Les appels d'offres publics du Bénin, collectés chaque jour au Journal officiel, dans La Nation, auprès de l'ARMP et des PRMP, et envoyés par e-mail dès qu'ils correspondent à vos critères.</p>
                </div>
                <div>
                    <h4>Le service</h4>
                    <ul>
                        <li><a href="{{ route('offre') }}">Appels d'offres</a></li>
                        <li><a href="{{ route('alerte') }}">Créer une alerte</a></li>
                        <li><a href="{{ route('pageFormation') }}">Formations</a></li>
                        <li><a href="{{ route('pageService') }}">Services</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Mon espace</h4>
                    <ul>
                        @auth
                            <li><a href="{{ route('moncompte') }}">Mon compte</a></li>
                        @else
                            <li><a href="{{ route('login') }}">Se connecter</a></li>
                        @endauth
                    </ul>
                </div>
                <div>
                    <h4>Informations</h4>
                    <ul>
                        @if (Route::has('legal.mentions'))<li><a href="{{ route('legal.mentions') }}">Mentions légales</a></li>@endif
                        @if (Route::has('legal.confidentialite'))<li><a href="{{ route('legal.confidentialite') }}">Confidentialité</a></li>@endif
                        @if (Route::has('legal.cgv'))<li><a href="{{ route('legal.cgv') }}">Conditions de vente</a></li>@endif
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© {{ date('Y') }} Le Consultant</span>
                <span>Un service de {{ config('legal.editeur.nom', 'ONE POINT COMMUNICATION') }}</span>
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
