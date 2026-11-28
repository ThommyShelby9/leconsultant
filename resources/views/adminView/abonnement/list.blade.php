@extends('layouts.admin')
@section('title', 'Formules')
@section('content')
    <div class="page-title"><h1>Formules d'abonnement</h1><a class="btn btn-red" href="{{ route('admin.pack.new') }}">Nouvelle formule</a></div>
    <p class="muted">La durée sert à calculer la fin de chaque abonnement payé. Seules les formules payantes sont proposées aux clients.</p>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Formule</th><th>Prix</th><th>Durée</th><th>Proposée</th><th></th></tr></thead>
        <tbody>@forelse ($pack as $p)
            <tr><td><strong>{{ $p->titre }}</strong></td><td>{{ number_format((int) $p->prix, 0, ',', ' ') }} F</td>
                <td>{{ $p->nombre }} {{ mb_strtolower($p->modalite) }}{{ $p->nombre > 1 && $p->modalite !== 'Mois' ? 's' : '' }}</td>
                <td>@if ($p->payant && $p->prix > 0)<span class="badge badge-green">Oui</span>@else<span class="badge badge-gray">Non</span>@endif</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('admin.pack.edit', $p->id) }}">Modifier</a></td></tr>
        @empty<tr><td colspan="5" class="empty">Aucune formule.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
