@extends('layouts.admin')
@section('title', 'Inscrits')
@section('content')
    <div class="page-title"><h1>Inscrits — {{ $formation->titre }}</h1><a class="btn btn-outline" href="{{ route('admin.formation.list') }}">‹ Formations</a></div>
    <p class="muted">{{ $nbreTicket }} inscrit(s) pour {{ $formation->nbrePlace }} place(s).</p>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Participant</th><th>E-mail</th><th>Téléphone</th><th>Ticket</th></tr></thead>
        <tbody>@forelse ($participants as $p)
            <tr><td>{{ $p->nomSociete ?: trim($p->prenoms . ' ' . $p->nom) }}</td><td class="small">{{ $p->email }}</td><td class="small">{{ $p->telephoneSociete ?: $p->telephone }}</td>
                <td class="small">{{ $p->idTransaction }}<div class="muted">{{ \Carbon\Carbon::parse($p->dateTicket)->translatedFormat('d M Y') }}</div></td></tr>
        @empty<tr><td colspan="4" class="empty">Aucun inscrit.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
