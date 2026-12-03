@php($me = auth('admin')->user())
@php($can = fn (array $perms) => $perms === ['super'] ? (bool) $me?->is_super : \App\Http\Middleware\AdminAccess::can($me, $perms))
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
                ['Contenus', [['admin.offre.list', 'Appels d\'offres', ['offres.voir', 'offres.publier']], ['admin.collecte.index', 'Offres collectées', ['collecte.relire']], ['admin.collecte.journal', 'Lire un journal', ['collecte.relire']], ['admin.collecte.sources', 'Sources de collecte', ['collecte.sources']], ['admin.formation.list', 'Formations', ['site.formations']], ['adminSite.services.list', 'Services du site', ['site.services']]]],
                ['Référentiels', [['admin.ac.list', 'Autorités contractantes', ['referentiels.gerer']], ['admin.categorie.list', 'Catégories d\'autorités', ['referentiels.gerer']], ['admin.direction.list', 'Directions et services', ['referentiels.gerer']], ['admin.type.list', 'Types et sources', ['referentiels.gerer']], ['admin.zone.list', 'Zones', ['referentiels.gerer']]]],
                ['Clients et ventes', [['admin.client.list', 'Clients', ['clients.voir']], ['admin.paiement.list', 'Paiements', ['paiements.voir']], ['admin.mail.list', 'E-mails envoyés', ['mails.voir']], ['admin.prospection.index', 'Prospection', ['prospection.gerer']], ['admin.pack.list', 'Formules', ['formules.gerer']]]],
                ['Équipe', [['admin.colab.list', 'Collaborateurs', ['collaborateurs.gerer']], ['admin.roles.index', 'Rôles et permissions', ['super']], ['admin.password', 'Mon mot de passe', []]]],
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
                <div class="who">{{ $me?->name }} · {{ $me?->is_super ? 'Super administrateur' : ($me?->adminRole?->nom ?? 'Sans rôle') }}</div>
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
