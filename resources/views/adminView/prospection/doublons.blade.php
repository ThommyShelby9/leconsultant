@extends('layouts.admin')
@section('title', 'Doublons possibles')
@section('content')
    <div class="page-title"><h1>Doublons possibles</h1><a class="btn btn-outline" href="{{ route('admin.prospection.index') }}">← Prospection</a></div>
    <p class="muted">Les noms identiques à l'écriture près (articles, « ET »/« & », forme juridique, lot, pluriel) sont fusionnés automatiquement chaque nuit.
        Ici, les noms seulement proches (faute de frappe, mot en plus) : choisissez la fiche à garder, ou indiquez que ce sont deux entreprises différentes.</p>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Entreprise A</th><th>Entreprise B</th><th></th></tr></thead>
        <tbody>@forelse ($paires as [$a, $b])
            <tr>
                @foreach ([$a, $b] as $x)
                    <td style="max-width:320px"><a href="{{ route('admin.prospection.voir', $x->id) }}"><strong>{{ $x->raison_sociale }}</strong></a>
                        <div class="muted small">{{ $x->nb_marches }} marché(s){{ $x->email ? ' · ' . $x->email : '' }}{{ $x->telephone ? ' · ' . $x->telephone : '' }}</div></td>
                @endforeach
                <td><div class="row-actions">
                    <form method="POST" action="{{ route('admin.prospection.fusionner') }}">@csrf<input type="hidden" name="garde" value="{{ $a->id }}"><input type="hidden" name="autre" value="{{ $b->id }}">
                        <button class="btn btn-primary btn-sm" type="submit">Fusionner (garder A)</button></form>
                    <form method="POST" action="{{ route('admin.prospection.fusionner') }}">@csrf<input type="hidden" name="garde" value="{{ $b->id }}"><input type="hidden" name="autre" value="{{ $a->id }}">
                        <button class="btn btn-outline btn-sm" type="submit">Fusionner (garder B)</button></form>
                    <form method="POST" action="{{ route('admin.prospection.distincts') }}">@csrf<input type="hidden" name="a" value="{{ $a->id }}"><input type="hidden" name="b" value="{{ $b->id }}">
                        <button class="btn btn-outline btn-sm" type="submit">Différentes</button></form>
                </div></td>
            </tr>
        @empty<tr><td colspan="3" class="empty">Aucun doublon possible.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
