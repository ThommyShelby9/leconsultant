{{-- Espace client : menu latéral + contenu (section 'account'). --}}
@extends('layouts.site')
@section('content')
<section class="section" style="padding-top:36px">
    <div class="container account-grid">
        <aside class="card account-nav" style="padding:12px">
            <div style="padding:10px 12px 14px;border-bottom:1px solid var(--border);margin-bottom:8px">
                <div style="font-weight:700;color:var(--ink)">{{ auth()->user()->nomSociete ?: trim(auth()->user()->prenoms . ' ' . auth()->user()->nom) }}</div>
                <div class="muted small">{{ auth()->user()->email }}</div>
            </div>
            @foreach ([['mes-alertes', 'Mes alertes'], ['mesAbonnements', 'Mon abonnement'], ['mesformations', 'Mes formations'], ['moncompte', 'Mon compte']] as [$r, $l])
                <a href="{{ route($r) }}" @class(['active' => request()->routeIs($r . '*')])>{{ $l }}</a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}" style="margin-top:8px;border-top:1px solid var(--border);padding-top:8px">
                @csrf
                <button type="submit" class="logout">Se déconnecter</button>
            </form>
        </aside>
        <div>@yield('account')</div>
    </div>
</section>
@endsection
