@extends('layouts.site')
@section('title', 'Choisir votre formule — Le Consultant')
@section('content')
<section class="section" style="padding-top:40px">
    <div class="container" style="max-width:880px">
        @include('flow.steps')
        <h1 style="font-size:1.7rem">Choisissez votre formule</h1>
        <p class="muted">L'abonnement active vos alertes et donne accès à tous les appels d'offres et à leurs dossiers.</p>
        @if ($errors->any())<div class="notice notice-error" style="margin:14px 0">{{ $errors->first() }}</div>@endif
        @if ($packs->isEmpty())
            <div class="card empty">Aucune formule n'est disponible pour le moment. Revenez un peu plus tard.</div>
        @else
            <form method="POST" action="{{ route('tarifs.choose') }}">
                @csrf
                <div class="grid {{ $packs->count() >= 3 ? 'grid-3' : ($packs->count() === 2 ? 'grid-2' : '') }}" style="{{ $packs->count() === 1 ? 'max-width:420px' : '' }}">
                    @foreach ($packs as $pack)
                        <label class="pack-option">
                            <input type="radio" name="pack" value="{{ $pack->id }}" @checked(old('pack', $chosen ?? ($loop->first ? $pack->id : null)) == $pack->id) required>
                            <div class="card price-card">
                                <h3>{{ $pack->titre }}</h3>
                                <div class="price">{{ number_format((int) $pack->prix, 0, ',', ' ') }} F <small>/ {{ $pack->nombre > 1 ? $pack->nombre . ' ' : '' }}{{ mb_strtolower($pack->modalite) }}</small></div>
                                <ul class="checklist">
                                    <li>Alertes par e-mail sur vos critères</li>
                                    <li>Tous les appels d'offres en cours</li>
                                    <li>Dossiers téléchargeables</li>
                                </ul>
                            </div>
                        </label>
                    @endforeach
                </div>
                <div style="display:flex;justify-content:space-between;gap:12px;margin-top:22px">
                    <a class="btn btn-outline" href="{{ route('alerte') }}">‹ Modifier l'alerte</a>
                    <button class="btn btn-red" type="submit">Continuer</button>
                </div>
            </form>
        @endif
    </div>
</section>
@endsection
