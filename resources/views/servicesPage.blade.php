@extends('layouts.site')

@section('title', 'Nos services — Le Consultant')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow" style="color:#fff">Accompagnement</span>
            <h1>Nos services</h1>
            <p>Au-delà de la veille, nous vous aidons à préparer et déposer des offres gagnantes.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if ($services->isEmpty())
                <div class="card empty">Nos services seront présentés ici très bientôt.</div>
            @else
                <div class="grid grid-3">
                    @foreach ($services as $item)
                        <article class="card offer">
                            @if ($item->image)
                                <img src="{{ asset($item->image) }}" alt="" loading="lazy" style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:var(--radius-sm)">
                            @endif
                            <h3 style="margin:0">{{ $item->titre }}</h3>
                            <p class="muted" style="margin:0">{{ $item->description }}</p>
                            @if (trim((string) $item->contenu) !== '' && trim((string) $item->contenu) !== trim((string) $item->description))
                                <details>
                                    <summary style="cursor:pointer;color:var(--blue);font-weight:600">En savoir plus</summary>
                                    <p style="white-space:pre-line;margin:12px 0 0">{{ $item->contenu }}</p>
                                </details>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="cta" style="margin-top:40px">
                <div>
                    <h2>Un marché en vue ?</h2>
                    <p>Commencez par une alerte : vous recevez chaque offre qui vous concerne, dès sa publication.</p>
                </div>
                <a class="btn btn-red" href="{{ route('alerte') }}">Créer mon alerte</a>
            </div>
        </div>
    </section>
@endsection
