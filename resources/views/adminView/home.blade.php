@extends('layouts.admin')
@section('title', 'Tableau de bord')
@section('content')
    <div class="page-title"><h1>Tableau de bord</h1>
        @if (\App\Http\Middleware\AdminAccess::can(auth('admin')->user(), ['offres.publier']))<a class="btn btn-red" href="{{ route('admin.offre.new') }}">Publier une offre</a>@endif
    </div>
    <div class="kpis">
        @foreach ($kpis as [$l, $v])<div class="kpi"><div class="v">{{ is_numeric($v) ? number_format($v, 0, ',', ' ') : $v }}</div><div class="l">{{ $l }}</div></div>@endforeach
    </div>
    @if ($aTraiter)<div class="notice notice-info" style="margin-bottom:18px">{{ $aTraiter }} offre(s) publiée(s) en attente d'envoi des alertes (envoi automatique dans les minutes qui viennent).</div>@endif
    @if (auth('admin')->user()->peut('paiements.voir'))
        <h2 style="font-size:1.1rem">Derniers paiements</h2>
        @include('adminView.paiements._table', ['rows' => $paiements])
    @endif
@endsection
