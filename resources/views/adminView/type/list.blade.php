@extends('layouts.admin')
@section('title', 'Types et sources')
@section('content')
    @php($groups = ['activite' => 'Domaines d\'activité', 'marche' => 'Types de marché', 'source' => 'Sources'])
    <div class="page-title"><h1>Types et sources</h1><a class="btn btn-red" href="{{ route('admin.type.new') }}">Nouvel élément</a></div>
    <p class="muted">Référentiels utilisés par les offres et les alertes des clients.</p>
    <div class="grid grid-3" style="align-items:start">
        @foreach ($groups as $key => $label)
            <div class="card" style="padding:16px">
                <h2 style="font-size:1rem">{{ $label }}</h2>
                @forelse ($types->where('useFor', $key) as $t)
                    <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 0;border-top:1px solid var(--border)">
                        <span>{{ $t->title }}</span>
                        <span class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('admin.type.edit', $t->id) }}">Modifier</a>
                            <form method="POST" action="{{ route('admin.da.delete', $t->id) }}" data-confirm="Supprimer « {{ $t->title }} » ?">@csrf @method('DELETE')<button class="btn btn-sm" style="color:var(--red-strong)">×</button></form></span>
                    </div>
                @empty<p class="muted small">Aucun élément.</p>@endforelse
            </div>
        @endforeach
    </div>
@endsection
