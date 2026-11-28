@extends('layouts.account')
@section('title', 'Mon abonnement — Le Consultant')
@section('account')
    <div class="page-title">
        <h1>Mon abonnement</h1>
        <a class="btn btn-red" href="{{ route('tarifs') }}">{{ $finActive ? 'Renouveler' : 'S\'abonner' }}</a>
    </div>
    <div class="card" style="margin-bottom:18px">
        @if ($courant)
            <span class="badge badge-green">Formule {{ $courant->titre }}</span>
            <h2 style="font-size:1.25rem;margin:10px 0 4px">Abonné jusqu'au {{ \Carbon\Carbon::parse($finActive)->translatedFormat('d F Y') }}</h2>
            <p class="muted" style="margin:0">
                {{ $courant->max_alertes === null ? 'Alertes illimitées' : $nbAlertes . ' alerte(s) active(s) sur ' . $courant->max_alertes }}.
                Sans renouvellement, l'abonnement s'arrête à cette date.
            </p>
        @else
            <span class="badge badge-amber">Aucun abonnement en cours</span>
            <h2 style="font-size:1.25rem;margin:10px 0 4px">Activez vos alertes</h2>
            <p class="muted" style="margin:0">Choisissez une formule pour recevoir vos alertes et accéder à tous les appels d'offres.</p>
        @endif
    </div>

    @if ($devis)
        <div class="card" style="margin-bottom:18px;border:2px solid var(--blue)">
            <h2 style="font-size:1.1rem;margin:0 0 6px">Passer à la formule {{ $devis['cible']->titre }}</h2>
            <p class="muted">Alertes illimitées jusqu'au {{ \Carbon\Carbon::parse($devis['abonnement']->dateFin)->translatedFormat('d F Y') }}. Vous payez seulement la différence pour les {{ $devis['jours'] }} jours restants.</p>
            <form class="toolbar" method="POST" action="{{ route('abonnement.passage') }}" style="margin:0">
                @csrf
                <input class="input" name="telephone" type="tel" value="{{ old('telephone', auth()->user()->telephone) }}" placeholder="Numéro Mobile Money" required style="max-width:240px">
                <button class="btn btn-red" type="submit">Payer {{ number_format($devis['montant'], 0, ',', ' ') }} F</button>
            </form>
        </div>
    @endif

    <h2 style="font-size:1.1rem">Historique</h2>
    @if ($abonnements->isEmpty())
        <div class="card empty">Aucun paiement pour le moment.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Formule</th><th>Durée</th><th>Début</th><th>Fin</th><th>Montant</th><th>Statut</th></tr></thead>
                <tbody>
                    @foreach ($abonnements as $a)
                        @php($fin = \Carbon\Carbon::parse($a->dateFin)->endOfDay())
                        <tr>
                            <td>{{ $a->titre ?? '—' }}</td>
                            <td>{{ $a->mois ? $a->mois . ' mois' : '—' }}</td>
                            <td>{{ \Carbon\Carbon::parse($a->dateDebut)->translatedFormat('d M Y') }}</td>
                            <td>{{ $fin->translatedFormat('d M Y') }}</td>
                            <td>{{ $a->montant ? number_format((int) $a->montant, 0, ',', ' ') . ' F' : '—' }}</td>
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
