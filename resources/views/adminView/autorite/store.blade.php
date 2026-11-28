@extends('layouts.admin')
@section('title', 'Autorités contractantes')
@section('content')
    <div class="page-title"><h1>Autorités contractantes</h1><a class="btn btn-red" href="{{ route('admin.ac.new') }}">Nouvelle autorité</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Autorité</th><th>Catégorie</th><th>Localisation</th><th>Contact</th><th></th></tr></thead>
        <tbody>@forelse ($autorites as $a)
            <tr><td><div style="display:flex;gap:10px;align-items:center"><img src="{{ $a->logo ? asset($a->logo) : asset('default_offres.jpg') }}" alt="" style="width:34px;height:34px;border-radius:8px;object-fit:cover;border:1px solid var(--border)"><div><strong>{{ $a->name }}</strong><div class="muted small">{{ $a->abreviation }}</div></div></div></td>
                <td class="small">{{ $a->title }}</td><td class="small">{{ $a->localisation }}</td><td class="small">{{ $a->contact }}<div class="muted">{{ $a->email }}</div></td>
                <td><div class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('admin.ac.see', $a->id) }}">Directions</a><a class="btn btn-outline btn-sm" href="{{ route('admin.ac.edit', $a->id) }}">Modifier</a></div></td></tr>
        @empty<tr><td colspan="5" class="empty">Aucune autorité.</td></tr>@endforelse</tbody>
    </table></div>
@endsection
