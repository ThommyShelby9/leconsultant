@extends('layouts.site')
@section('title', 'Paiement — Le Consultant')
@section('content')
<section class="section" style="padding-top:40px">
    <div class="container" style="max-width:720px">
        @include('flow.steps')
        <div class="card" style="padding:32px">
            <h1 style="font-size:1.7rem">Paiement</h1>
            @if ($active)
                <div class="notice notice-info" style="margin:12px 0 18px">Vous avez déjà un abonnement en cours : cette période commencera à sa date de fin.</div>
            @endif
            <dl class="summary" style="margin:18px 0 24px">
                <dt>Formule</dt><dd>{{ $pack->titre }} — {{ $pack->max_alertes === null ? 'alertes illimitées' : $pack->max_alertes . ' alertes' }}</dd>
                <dt>Durée</dt><dd>{{ $mois }} mois{{ $remise ? ' (remise de ' . $remise . ' %)' : '' }}</dd>
                <dt>Compte</dt><dd>{{ $user->email }}</dd>
                <dt>Alertes</dt><dd>{{ $alertes }} alerte{{ $alertes > 1 ? 's' : '' }} enregistrée{{ $alertes > 1 ? 's' : '' }}</dd>
                <dt>Montant</dt><dd style="font-size:1.3rem">{{ number_format($montant, 0, ',', ' ') }} F CFA</dd>
            </dl>
            @if ($errors->any())<div class="notice notice-error" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif
            <form class="form-grid" method="POST" action="{{ route('flow.paiement.go') }}">
                @csrf
                <input type="hidden" name="pack" value="{{ $pack->id }}">
                <input type="hidden" name="mois" value="{{ $mois }}">
                <div class="field @error('telephone') has-error @enderror">
                    <label for="telephone">Numéro Mobile Money</label>
                    <input class="input" id="telephone" name="telephone" type="tel" value="{{ old('telephone', $user->telephone) }}" required autocomplete="tel">
                    <div class="hint">Vous serez redirigé vers PayPlus pour payer par Mobile Money ou carte bancaire, puis vous reviendrez ici automatiquement.</div>
                </div>
                <button class="btn btn-red btn-block" type="submit">Payer {{ number_format($montant, 0, ',', ' ') }} F</button>
            </form>
        </div>
    </div>
</section>
@endsection
