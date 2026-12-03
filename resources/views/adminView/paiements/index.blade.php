@extends('layouts.admin')
@section('title', 'Paiements')
@section('content')
    <div class="page-title"><h1>Paiements</h1><div class="kpi" style="padding:10px 16px"><span class="v" style="font-size:1.2rem">{{ number_format((float) $totalMois, 0, ',', ' ') }} F</span> <span class="l">encaissés ce mois-ci</span></div></div>
    <form class="toolbar" method="GET">
        <input class="input" name="q" value="{{ request('q') }}" placeholder="E-mail ou référence">
        <select class="input" name="status"><option value="">Tous les statuts</option>@foreach (['COMPLETED' => 'Payé', 'PENDING' => 'En attente', 'FAILED' => 'Échoué', 'EXPIRED' => 'Expiré (non payé)'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
        <select class="input" name="type"><option value="">Abonnements et formations</option><option value="subscription" @selected(request('type') === 'subscription')>Abonnements</option><option value="formation" @selected(request('type') === 'formation')>Formations</option></select>
        <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
    </form>
    @include('adminView.paiements._table', ['rows' => $rows])
    {{ $rows->links('includes.pagination') }}
@endsection
