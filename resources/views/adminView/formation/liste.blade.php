@extends('layouts.admin')
@section('title', 'Formations')
@section('content')
    <div class="page-title"><h1>Formations</h1><a class="btn btn-red" href="{{ route('admin.formation.new') }}">Nouvelle formation</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Formation</th><th>Début</th><th>Prix</th><th>Inscrits</th><th></th></tr></thead>
        <tbody>@forelse ($formations as $f)
            <tr><td><strong>{{ $f->titre }}</strong><div class="muted small">{{ $f->niveau }} · {{ $f->dureeNbre }} {{ $f->dureeMode }}</div></td>
                <td class="small">{{ \Carbon\Carbon::parse($f->firstDate)->translatedFormat('d M Y') }} {{ $f->firstTime }}</td>
                <td>{{ number_format((int) $f->prix, 0, ',', ' ') }} F</td>
                <td>{{ $f->inscrits }} / {{ $f->nbrePlace }}</td>
                <td><div class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('admin.formation.participant', $f->id) }}">Inscrits</a><a class="btn btn-outline btn-sm" href="{{ route('admin.formation.edit', $f->id) }}">Modifier</a></div></td></tr>
        @empty<tr><td colspan="5" class="empty">Aucune formation.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
