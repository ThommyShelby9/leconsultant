@extends('layouts.account')
@section('title', 'Mes formations — Le Consultant')
@section('account')
    <div class="page-title">
        <h1>Mes formations</h1>
        <a class="btn btn-outline" href="{{ route('pageFormation') }}">Voir les formations</a>
    </div>
    @forelse ($mesformations as $item)
        <div class="card" style="margin-bottom:12px">
            <div class="alert-row">
                <div style="display:flex;gap:14px;align-items:center;flex:1;min-width:240px">
                    <img src="{{ $item->imageForm ? asset($item->imageForm) : asset('default_offres.jpg') }}" alt="" style="width:64px;height:64px;border-radius:12px;object-fit:cover">
                    <div>
                        <div style="font-weight:700;color:var(--ink)">{{ $item->titre }}</div>
                        <div class="muted small">Session du {{ \Carbon\Carbon::parse($item->firstDate)->translatedFormat('d M Y') }} · ticket du {{ \Carbon\Carbon::parse($item->dateTicket)->translatedFormat('d M Y') }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('DownTicket') }}" target="_blank">
                    @csrf
                    <input type="hidden" name="id" value="{{ $item->id }}">
                    <input type="hidden" name="trans" value="{{ $item->idTransaction }}">
                    <button class="btn btn-primary btn-sm" type="submit">Télécharger mon ticket</button>
                </form>
            </div>
        </div>
    @empty
        <div class="card empty">Vous n'êtes inscrit à aucune formation. <a href="{{ route('pageFormation') }}">Découvrir les formations</a>.</div>
    @endforelse
@endsection
