@extends('layouts.site')

@section('title', $formation->titre . ' — Formations Le Consultant')

@section('content')
    @php($start = \Carbon\Carbon::parse($formation->firstDate))
    <section class="page-hero">
        <div class="container">
            <a href="{{ route('pageFormation') }}" style="color:#cfe0ff;font-size:.9rem">‹ Toutes les formations</a>
            <h1 style="margin-top:10px">{{ $formation->titre }}</h1>
            <p>{{ $formation->niveau }} · {{ $formation->dureeNbre }} {{ $formation->dureeMode }} · {{ $formation->lieu }}</p>
        </div>
    </section>

    <section class="section">
        <div class="container" style="display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:28px;align-items:start">
            <div class="stack">
                @if ($formation->imageForm)
                    <img src="{{ asset($formation->imageForm) }}" alt="" style="width:100%;border-radius:var(--radius);aspect-ratio:16/8;object-fit:cover">
                @endif
                <div class="card">
                    <h2 style="font-size:1.3rem">Présentation</h2>
                    <p style="white-space:pre-line;margin:0">{{ $formation->description }}</p>
                </div>
                @if (trim((string) $formation->contenu) !== '')
                    <div class="card">
                        <h2 style="font-size:1.3rem">Programme</h2>
                        <p style="white-space:pre-line;margin:0">{{ $formation->contenu }}</p>
                    </div>
                @endif
                @if (trim((string) $formation->competence) !== '')
                    <div class="card">
                        <h2 style="font-size:1.3rem">Compétences visées</h2>
                        <p style="white-space:pre-line;margin:0">{{ $formation->competence }}</p>
                    </div>
                @endif
            </div>

            <aside class="card" style="position:sticky;top:88px">
                <div class="price">{{ number_format((int) $formation->prix, 0, ',', ' ') }} F</div>
                <dl style="display:grid;grid-template-columns:max-content 1fr;gap:8px 14px;margin:18px 0">
                    <dt class="muted">Début</dt><dd style="margin:0"><strong>{{ $start->translatedFormat('d M Y') }}</strong>{{ $formation->firstTime ? ' à ' . $formation->firstTime : '' }}</dd>
                    <dt class="muted">Durée</dt><dd style="margin:0">{{ $formation->dureeNbre }} {{ $formation->dureeMode }}</dd>
                    <dt class="muted">Lieu</dt><dd style="margin:0">{{ $formation->lieu }}</dd>
                    <dt class="muted">Places</dt><dd style="margin:0">{{ $formation->nbrePlace }}</dd>
                    @if ($formation->confName)<dt class="muted">Formateur</dt><dd style="margin:0">{{ $formation->confName }}@if ($formation->confPost), {{ $formation->confPost }}@endif</dd>@endif
                </dl>
                @if ($start->isPast())
                    <div class="notice notice-info">Cette session est passée. Les prochaines dates seront publiées ici.</div>
                @else
                    @auth
                        <form action="{{ route('formation.initiate', ['formationId' => $formation->id]) }}" method="POST">
                            @csrf
                            <button class="btn btn-red btn-block" type="submit">S'inscrire et payer</button>
                        </form>
                        <p class="muted small" style="margin:10px 0 0">Paiement sécurisé par Mobile Money ou carte. Votre ticket est disponible dans « Mes formations ».</p>
                    @else
                        <a class="btn btn-red btn-block" href="{{ route('login') }}">Se connecter pour s'inscrire</a>
                    @endauth
                @endif
            </aside>
        </div>
    </section>
@endsection

@push('head')
<style>@media (max-width: 900px) { .section > .container[style*="340px"] { grid-template-columns: 1fr !important; } aside.card { position: static !important; } }</style>
@endpush
