@extends('layouts.admin')
@section('title', 'Services du site')
@section('content')
    <div class="page-title"><h1>Services du site</h1><a class="btn btn-red" href="{{ route('adminSite.services.new') }}">Nouveau service</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Service</th><th>Statut</th><th></th></tr></thead>
        <tbody>@forelse ($services as $s)
            <tr><td><strong>{{ $s->titre }}</strong><div class="muted small">{{ \Illuminate\Support\Str::limit($s->description, 120) }}</div></td>
                <td>@if ($s->statut)<span class="badge badge-green">Affiché</span>@else<span class="badge badge-gray">Masqué</span>@endif</td>
                <td><div class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('adminSite.services.edit', $s->id) }}">Modifier</a>
                    <form method="POST" action="{{ $s->statut ? route('adminSite.hide.service', $s->id) : route('adminSite.show.service', $s->id) }}">@csrf<button class="btn btn-sm">{{ $s->statut ? 'Masquer' : 'Afficher' }}</button></form></div></td></tr>
        @empty<tr><td colspan="3" class="empty">Aucun service.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
