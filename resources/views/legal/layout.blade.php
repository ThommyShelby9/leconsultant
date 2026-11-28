@extends('layouts.site')

@section('title', $titre . ' — Le Consultant')

@section('content')
    @php($e = config('legal.editeur'))
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow" style="color:#fff">Informations légales</span>
            <h1>{{ $titre }}</h1>
            <p>Dernière mise à jour : {{ config('legal.mise_a_jour') }}</p>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <article class="card legal" style="max-width:860px;margin:0 auto;line-height:1.7">
                @yield('legal')
            </article>
            <p class="muted small" style="text-align:center;margin-top:18px">
                <a href="{{ route('legal.mentions') }}">Mentions légales</a> · <a href="{{ route('legal.cgv') }}">Conditions générales de vente</a> · <a href="{{ route('legal.confidentialite') }}">Confidentialité</a>
            </p>
        </div>
    </section>
@endsection
