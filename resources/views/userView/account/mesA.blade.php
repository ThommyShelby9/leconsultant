@extends('layouts.account')
@section('title', 'Mon abonnement — Le Consultant')
@section('account')
    <div class="page-title">
        <h1>Mon abonnement</h1>
        <a class="btn btn-red" href="{{ route('tarifs') }}">{{ $finActive ? 'Prolonger' : 'S\'abonner' }}</a>
    </div>
    <div class="card" style="margin-bottom:18px">
        @if ($finActive)
            <span class="badge badge-green">Actif</span>
            <h2 style="font-size:1.25rem;margin:10px 0 4px">Abonné jusqu'au {{ \Carbon\Carbon::parse($finActive)->translatedFormat('d F Y') }}</h2>
            <p class="muted" style="margin:0">Vos alertes sont envoyées et tous les appels d'offres vous sont ouverts. Un nouveau paiement prolonge la période à partir de cette date.</p>
        @else
            <span class="badge badge-amber">Aucun abonnement en cours</span>
            <h2 style="font-size:1.25rem;margin:10px 0 4px">Activez vos alertes</h2>
            <p class="muted" style="margin:0">Choisissez une formule pour recevoir vos alertes et accéder à tous les appels d'offres.</p>
        @endif
    </div>
    <h2 style="font-size:1.1rem">Historique</h2>
    @if ($abonnements->isEmpty())
        <div class="card empty">Aucun paiement pour le moment.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Formule</th><th>Début</th><th>Fin</th><th>Montant</th><th>Statut</th></tr></thead>
                <tbody>
                    @foreach ($abonnements as $a)
                        @php($fin = \Carbon\Carbon::parse($a->dateFin)->endOfDay())
                        <tr>
                            <td>{{ $a->titre ?? '—' }}</td>
                            <td>{{ \Carbon\Carbon::parse($a->dateDebut)->translatedFormat('d M Y') }}</td>
                            <td>{{ $fin->translatedFormat('d M Y') }}</td>
                            <td>{{ $a->prix ? number_format((int) $a->prix, 0, ',', ' ') . ' F' : '—' }}</td>
                            <td>
                                @if ($a->stop)<span class="badge badge-gray">Arrêté</span>
                                @elseif ($fin->isPast())<span class="badge badge-gray">Terminé</span>
                                @elseif (\Carbon\Carbon::parse($a->dateDebut)->isFuture())<span class="badge">À venir</span>
                                @else<span class="badge badge-green">En cours</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
