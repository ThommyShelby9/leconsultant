@extends('layouts.admin')
@section('title', 'Formules')
@section('content')
    <div class="page-title"><h1>Formules et tarifs</h1><a class="btn btn-red" href="{{ route('admin.pack.new') }}">Nouvelle formule</a></div>
    <p class="muted">Prix mensuel et nombre d'alertes de chaque formule. Les remises par durée s'appliquent à toutes les formules.</p>
    <div class="table-wrap" style="margin-bottom:24px"><table class="table">
        <thead><tr><th>Formule</th><th>Prix mensuel</th><th>Alertes</th><th>En vente</th><th></th></tr></thead>
        <tbody>@forelse ($pack as $p)
            <tr><td><strong>{{ $p->titre }}</strong></td><td>{{ number_format((int) $p->prix, 0, ',', ' ') }} F</td>
                <td>{{ $p->max_alertes === null ? 'Illimitées' : $p->max_alertes }}</td>
                <td>@if ($p->payant && $p->prix > 0)<span class="badge badge-green">Oui</span>@else<span class="badge badge-gray">Non</span>@endif</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('admin.pack.edit', $p->id) }}">Modifier</a></td></tr>
        @empty<tr><td colspan="5" class="empty">Aucune formule.</td></tr>@endforelse</tbody>
    </table></div>
    <h2 style="font-size:1.1rem">Durées et remises</h2>
    <form class="form-card" method="POST" action="{{ route('admin.pack.durees') }}" style="max-width:620px">
        @csrf
        <table class="table" style="margin-bottom:14px"><thead><tr><th>Durée</th><th>Remise (%)</th><th>Proposée</th></tr></thead><tbody>
            @foreach ($durees as $d)
                <tr><td><strong>{{ $d->mois }} mois</strong></td>
                    <td><input class="input" type="number" min="0" max="90" name="durees[{{ $d->mois }}][remise]" value="{{ $d->remise }}" style="max-width:110px"></td>
                    <td><label class="check"><input type="hidden" name="durees[{{ $d->mois }}][actif]" value="0"><input type="checkbox" name="durees[{{ $d->mois }}][actif]" value="1" @checked($d->actif) @disabled($d->mois == 1)> Oui</label></td></tr>
            @endforeach
        </tbody></table>
        <div class="form-actions"><button class="btn btn-primary">Enregistrer les durées</button></div>
    </form>
@endsection
