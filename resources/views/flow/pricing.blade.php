@extends('layouts.site')
@section('title', 'Choisir votre formule — Le Consultant')
@section('content')
<section class="section" style="padding-top:40px">
    <div class="container" style="max-width:880px">
        @include('flow.steps')
        <h1 style="font-size:1.7rem">Choisissez votre formule</h1>
        <p class="muted">L'abonnement active vos alertes et donne accès à tous les appels d'offres et à leurs dossiers. Il s'arrête à la fin de la période si vous ne le renouvelez pas.</p>
        @if ($errors->any())<div class="notice notice-error" style="margin:14px 0">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('tarifs.choose') }}" id="pricing">
            @csrf
            <fieldset style="border:0;padding:0;margin:20px 0 0">
                <legend style="font-weight:700;color:var(--ink);margin-bottom:10px">1. Durée</legend>
                <div class="choices">
                    @foreach ($durees as $m => $r)
                        <label class="choice"><input type="radio" name="mois" value="{{ $m }}" data-remise="{{ $r }}" @checked(old('mois', $mois) == $m)><span>{{ $m }} mois{{ $r ? ' · −' . $r . ' %' : '' }}</span></label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset style="border:0;padding:0;margin:22px 0 0">
                <legend style="font-weight:700;color:var(--ink);margin-bottom:10px">2. Formule</legend>
                <div class="grid grid-2">
                    @foreach ($packs as $pack)
                        <label class="pack-option">
                            <input type="radio" name="pack" value="{{ $pack->id }}" data-prix="{{ $pack->prix }}" @checked(old('pack', $chosen ?? ($loop->first ? $pack->id : null)) == $pack->id) required>
                            <div class="card price-card {{ $pack->max_alertes === null ? 'featured' : '' }}">
                                <h3>{{ $pack->titre }}</h3>
                                <div class="price">{{ number_format((int) $pack->prix, 0, ',', ' ') }} F <small>/ mois</small></div>
                                <ul class="checklist">
                                    <li>{{ $pack->max_alertes === null ? 'Alertes illimitées' : $pack->max_alertes . ' alertes' }} par e-mail</li>
                                    <li>Tous les appels d'offres en cours</li>
                                    <li>Dossiers téléchargeables</li>
                                    @if ($pack->max_alertes !== null)<li>Passage à l'Illimité à tout moment, en payant la différence</li>@endif
                                </ul>
                                <div class="muted small" data-total-for="{{ $pack->id }}"></div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:22px;flex-wrap:wrap">
                <a class="btn btn-outline" href="{{ route('alerte') }}">‹ Modifier l'alerte</a>
                <div style="display:flex;gap:14px;align-items:center"><strong id="total" style="font-size:1.2rem;color:var(--ink)"></strong><button class="btn btn-red" type="submit">Continuer</button></div>
            </div>
        </form>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function () {
  var f = document.getElementById('pricing'); if (!f) return;
  var fmt = function (n) { return n.toLocaleString('fr-FR').replace(/ /g, ' ') + ' F'; };
  function update() {
    var m = f.querySelector('input[name=mois]:checked'), p = f.querySelector('input[name=pack]:checked');
    if (!m) return;
    var mois = +m.value, r = +m.dataset.remise;
    f.querySelectorAll('input[name=pack]').forEach(function (el) {
      var t = Math.round(el.dataset.prix * mois * (100 - r) / 100);
      var box = f.querySelector('[data-total-for="' + el.value + '"]');
      box.textContent = mois > 1 ? fmt(t) + ' pour ' + mois + ' mois' + (r ? ' (au lieu de ' + fmt(el.dataset.prix * mois) + ')' : '') : '';
      if (p && el === p) document.getElementById('total').textContent = 'Total : ' + fmt(t);
    });
  }
  f.addEventListener('change', update); update();
})();
</script>
@endpush
