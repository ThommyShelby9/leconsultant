@extends('layouts.site')
@section('title', 'Confirmation du paiement — Le Consultant')
@section('content')
<section class="section" style="padding-top:56px">
    <div class="container" style="max-width:560px">
        <div class="card center" style="padding:40px 28px" id="pay-box" data-status-url="{{ route('payment.status', $transaction->id) }}">
            @if ($status === 'FAILED')
                <h1 style="font-size:1.5rem">Paiement non abouti</h1>
                <p class="muted">Le paiement a été annulé ou refusé. Aucun montant n'a été débité pour cette tentative.</p>
                <a class="btn btn-red" href="{{ $transaction->type === 'subscription' ? route('tarifs') : route('pageFormation') }}">Réessayer</a>
            @else
                <div aria-hidden="true" style="width:46px;height:46px;border-radius:50%;border:4px solid var(--blue-soft);border-top-color:var(--blue);margin:0 auto 18px;animation:spin 1s linear infinite"></div>
                <h1 style="font-size:1.5rem">Confirmation de votre paiement…</h1>
                <p class="muted" id="pay-msg">Validez le paiement sur votre téléphone si ce n'est pas déjà fait. Cette page se met à jour toute seule.</p>
                <p class="small muted">Référence : {{ $transaction->reference }}</p>
            @endif
        </div>
    </div>
</section>
@endsection
@push('head')<style>@keyframes spin { to { transform: rotate(360deg); } }</style>@endpush
@push('scripts')
@if ($status !== 'FAILED')
<script>
(function () {
  var box = document.getElementById('pay-box'), tries = 0;
  function check() {
    tries++;
    fetch(box.dataset.statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.status === 'COMPLETED' && d.redirect) { window.location = d.redirect; return; }
        if (d.status === 'FAILED') { window.location.reload(); return; }
        if (tries < 60) setTimeout(check, 5000);
        else document.getElementById('pay-msg').textContent = 'La confirmation prend plus de temps que prévu. Vous recevrez un e-mail dès qu\'elle arrive ; vous pouvez fermer cette page.';
      })
      .catch(function () { if (tries < 60) setTimeout(check, 8000); });
  }
  setTimeout(check, 3000);
})();
</script>
@endif
@endpush
