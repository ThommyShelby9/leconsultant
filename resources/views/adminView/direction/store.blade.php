@extends('layouts.admin')
@section('title', 'Directions et services')
@section('content')
    <div class="page-title"><h1>Directions et services</h1><a class="btn btn-red" href="{{ route('admin.direction.create') }}">Nouvelle direction</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Direction / service</th><th>Autorité</th><th>Catégorie</th><th></th></tr></thead>
        <tbody>@forelse ($directions as $d)
            <tr><td><strong>{{ $d->name }}</strong> <span class="muted small">{{ $d->abreviation }}</span></td><td class="small">{{ $d->name_aut }}</td><td class="small">{{ $d->title }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('admin.direction.edit', $d->id) }}">Modifier</a></td></tr>
        @empty<tr><td colspan="4" class="empty">Aucune direction.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
