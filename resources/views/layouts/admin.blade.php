@php($me = auth('admin')->user())
@php($can = fn (array $roles) => \App\Http\Middleware\AdminAccess::can($me, $roles))
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Administration') — Le Consultant</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="admin">
    @include('includes.flash')
    <div class="admin-shell">
        <aside class="admin-side" id="admin-side">
            <a class="logo" href="{{ route('admin.home') }}"><img src="{{ asset('assets/img/logo-leconsultant.png') }}" alt="Le Consultant"></a>
            @php($nav = [
                [null, [['admin.home', 'Tableau de bord', []]]],
                ['Contenus', [['admin.offre.list', 'Appels d\'offres', [2]], ['admin.collecte.index', 'Offres collectées', [2]], ['admin.collecte.journal', 'Lire un journal', [2]], ['admin.collecte.sources', 'Sources de collecte', [2]], ['admin.formation.list', 'Formations', [3]], ['adminSite.services.list', 'Services du site', [3]]]],
                ['Référentiels', [['admin.ac.list', 'Autorités contractantes', [2]], ['admin.categorie.list', 'Catégories d\'autorités', [2]], ['admin.direction.list', 'Directions et services', [2]], ['admin.type.list', 'Types et sources', [2]], ['admin.zone.list', 'Zones', [2]]]],
                ['Clients et ventes', [['admin.client.list', 'Clients', [1]], ['admin.paiement.list', 'Paiements', [1]], ['admin.mail.list', 'E-mails envoyés', [1]], ['admin.prospection.index', 'Prospection', [1]], ['admin.pack.list', 'Formules', [1]]]],
                ['Équipe', [['admin.colab.list', 'Collaborateurs', [1]], ['admin.password', 'Mon mot de passe', []]]],
            ])
            @foreach ($nav as [$title, $items])
                @php($visible = array_filter($items, fn ($i) => Route::has($i[0]) && (!$i[2] || $can($i[2]))))
                @continue(!$visible)
                @if ($title)<h6>{{ $title }}</h6>@endif
                @foreach ($visible as [$route, $label])
                    <a href="{{ route($route) }}" @class(['active' => request()->routeIs(preg_replace('/\.(list|home)$/', '', $route) . '*')])>{{ $label }}</a>
                @endforeach
            @endforeach
            <form method="POST" action="{{ route('admin.logout') }}" style="margin-top:18px;border-top:1px solid rgba(255,255,255,.12);padding-top:10px">
                @csrf <button type="submit">Se déconnecter</button>
            </form>
        </aside>
        <div class="admin-main">
            <div class="admin-top">
                <button class="btn btn-outline btn-sm mobile-bar" type="button" onclick="document.getElementById('admin-side').classList.toggle('open')">Menu</button>
                <div class="who">{{ $me?->name }} · {{ \App\Http\Middleware\AdminAccess::ROLES[(int) $me?->role] ?? '' }}</div>
                <a class="small" href="{{ route('welcome') }}" target="_blank" rel="noopener">Voir le site ↗</a>
            </div>
            <div class="admin-body">
                @if ($errors->any())
                    <div class="notice notice-error" style="margin-bottom:16px">@if ($errors->count() === 1){{ $errors->first() }}@else<ul style="margin:0;padding-left:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif</div>
                @endif
                @foreach (['msg-success' => 'success', 'msg-succes' => 'success', 'msg-error' => 'error'] as $k => $t)
                    @if (session($k))<div class="notice notice-{{ $t }}" style="margin-bottom:16px">{{ session($k) }}</div>@endif
                @endforeach
                @yield('content')
            </div>
        </div>
    </div>
    <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
