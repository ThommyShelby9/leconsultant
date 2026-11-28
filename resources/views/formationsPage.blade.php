@extends('layouts.site')

@section('title', 'Formations — Le Consultant')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow" style="color:#fff">Se former</span>
            <h1>Formations</h1>
            <p>Des sessions pratiques pour répondre aux marchés publics et monter des dossiers solides.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if ($formations->isEmpty())
                <div class="card empty">Aucune formation programmée pour le moment.</div>
            @else
                <div class="grid grid-3">
                    @foreach ($formations as $item)
                        @php($past = \Carbon\Carbon::parse($item->firstDate)->isPast())
                        <a class="card card-link offer" style="padding:0;overflow:hidden" href="{{ route('formation.item', [$item->id, \Illuminate\Support\Str::slug($item->titre)]) }}">
                            <img src="{{ $item->imageForm ? asset($item->imageForm) : asset('default_offres.jpg') }}" alt="" loading="lazy" style="width:100%;aspect-ratio:16/9;object-fit:cover;background:#eef0f3">
                            <div style="padding:20px;display:flex;flex-direction:column;gap:10px;flex:1">
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <span class="badge">{{ $item->niveau }}</span>
                                    @if ($past)<span class="badge badge-gray">Session passée</span>@endif
                                </div>
                                <h3 style="margin:0">{{ $item->titre }}</h3>
                                <p class="muted small" style="margin:0">{{ \Illuminate\Support\Str::limit($item->description, 140) }}</p>
                                <div class="offer-meta">
                                    <span><strong>{{ \Carbon\Carbon::parse($item->firstDate)->translatedFormat('d M Y') }}</strong> · {{ $item->lieu }}</span>
                                    <span><strong>{{ number_format((int) $item->prix, 0, ',', ' ') }} F</strong></span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
                {{ $formations->links('includes.pagination') }}
            @endif
        </div>
    </section>
@endsection
