@extends('layouts.site')
@section('title', 'Vérifiez votre adresse e-mail — Le Consultant')
@section('content')
    @component('includes.auth-card', ['title' => 'Vérifiez votre adresse e-mail', 'subtitle' => 'Nous vous avons envoyé un lien de confirmation. Ouvrez-le pour activer votre compte.'])
        @if (session('status') === 'verification-link-sent')
            <div class="notice notice-success" style="margin-bottom:18px">Un nouveau lien vient d'être envoyé à votre adresse e-mail.</div>
        @endif
        <p class="muted small">Rien reçu ? Vérifiez vos courriers indésirables, ou demandez un nouveau lien.</p>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn btn-primary btn-block" type="submit">Renvoyer le lien</button>
        </form>
    @endcomponent
@endsection
