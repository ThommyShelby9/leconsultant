@extends('layouts.account')
@section('title', 'Mes alertes — Le Consultant')
@section('account')
    <div class="page-title">
        <h1>Mes alertes</h1>
        <a class="btn btn-red" href="{{ route('alerte') }}">Nouvelle alerte</a>
    </div>
    @unless ($active)
        <div class="notice notice-warning" style="margin-bottom:18px">Vos alertes sont enregistrées mais en attente : elles seront envoyées dès que votre abonnement sera actif.
            <a href="{{ route('tarifs') }}">Choisir une formule</a></div>
    @endunless
    @forelse ($alertes as $a)
        <div class="card" style="margin-bottom:12px">
            <div class="alert-row">
                <div style="flex:1;min-width:240px">
                    <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px">
                        @if ($a->stop)<span class="badge badge-gray">En pause</span>@elseif ($active)<span class="badge badge-green">Active</span>@else<span class="badge badge-amber">En attente d'abonnement</span>@endif
                        <span class="muted small">Créée le {{ \Carbon\Carbon::parse($a->dateDebut ?? $a->created_at)->translatedFormat('d M Y') }}</span>
                    </div>
                    <div style="color:var(--ink);font-weight:600">{{ $a->details }}</div>
                </div>
                <div class="actions">
                    <form method="POST" action="{{ route('mes-alertes.toggle', $a->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">{{ $a->stop ? 'Réactiver' : 'Mettre en pause' }}</button></form>
                    <form method="POST" action="{{ route('mes-alertes.destroy', $a->id) }}" data-confirm="Supprimer cette alerte ?">@csrf @method('DELETE')<button class="btn btn-sm" type="submit" style="color:var(--red-strong)">Supprimer</button></form>
                </div>
            </div>
        </div>
    @empty
        <div class="card empty">Vous n'avez pas encore d'alerte. <a href="{{ route('alerte') }}">Créez votre première alerte</a>.</div>
    @endforelse
@endsection
