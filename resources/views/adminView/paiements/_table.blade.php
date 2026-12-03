@if ($rows->isEmpty())
    <div class="card empty">Aucun paiement.</div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Date</th><th>Client</th><th>Objet</th><th>Montant</th><th>Référence</th><th>Statut</th></tr></thead>
            <tbody>
            @foreach ($rows as $p)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d M Y H:i') }}</td>
                    <td>{{ $p->nomSociete ?: trim(($p->prenoms ?? '') . ' ' . ($p->nom ?? '')) }}<div class="muted small">{{ $p->email }}</div></td>
                    <td>{{ $p->type === 'subscription' ? 'Abonnement' : ($p->type === 'formation' ? 'Formation' : $p->type) }}</td>
                    <td>{{ number_format((float) $p->amount, 0, ',', ' ') }} F</td>
                    <td class="small">{{ $p->reference }}</td>
                    <td>@php($st = ['COMPLETED' => ['Payé', 'badge-green'], 'PENDING' => ['En attente', 'badge-amber'], 'FAILED' => ['Échoué', 'badge-red'], 'EXPIRED' => ['Expiré (non payé)', 'badge-gray']][$p->status] ?? [$p->status, 'badge-gray'])<span class="badge {{ $st[1] }}">{{ $st[0] }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
