{{-- Rappel de renouvellement : à partir de 10 jours avant la fin du dernier abonnement payé, avec décompte. --}}
@auth('web')
    @php($finAbo = \App\Support\Tarifs::finAbonnement((int) auth('web')->id()))
    @if ($finAbo && $finAbo->copy()->endOfDay()->lte(now()->addDays(10)))
        @php($finExacte = $finAbo->copy()->endOfDay())
        <div class="renew-bar" role="status">
            <div class="container">
                <span>Votre abonnement se termine dans <strong data-countdown="{{ $finExacte->toIso8601String() }}">{{ (int) ceil(now()->diffInHours($finExacte) / 24) }} jours</strong>. Sans renouvellement, vos alertes s'arrêteront.</span>
                <a class="btn btn-light btn-sm" href="{{ route('tarifs') }}">Renouveler</a>
            </div>
        </div>
    @endif
@endauth
