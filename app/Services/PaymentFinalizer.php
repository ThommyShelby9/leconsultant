<?php

namespace App\Services;

use App\Models\Abonnement;
use App\Models\Pack;
use App\Models\PaymentTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Finalisation d'un paiement PayPlus (refonte, novembre 2026).
 *
 * Le rappel de PayPlus et la page d'attente ne font jamais confiance aux données reçues : le statut est
 * redemandé à PayPlus (checkout-invoice/confirm), le montant payé doit correspondre à la transaction, et
 * l'activation (abonnement ou ticket de formation) n'a lieu qu'une fois, même si le rappel est rejoué.
 */
class PaymentFinalizer
{
    public function __construct(private PaymentService $payplus) {}

    /** Vérifie auprès de PayPlus et active si payé. Retourne le statut local : PENDING, COMPLETED ou FAILED. */
    public function verifyAndActivate(PaymentTransaction $tx): string
    {
        if ($tx->status === 'COMPLETED') {
            return 'COMPLETED';
        }

        $check = $this->payplus->checkTransactionStatus($tx->id);
        if (!($check['success'] ?? false)) {
            return $tx->status;
        }
        $status = strtolower((string) ($check['status'] ?? ''));
        $response = (array) ($check['payplus_response'] ?? []);

        if ($status === 'completed') {
            $paid = $response['invoice']['total_amount'] ?? $response['total_amount'] ?? null;
            if ($paid !== null && abs((float) $paid - (float) $tx->amount) >= 1) {
                Log::warning('Paiement PayPlus : montant différent de la transaction, non activé', ['transaction' => $tx->id, 'paye' => $paid, 'attendu' => $tx->amount]);
                return $tx->status;
            }
            // Passage à COMPLETED une seule fois : seul l'appel qui l'obtient active.
            $won = PaymentTransaction::where('id', $tx->id)->where('status', '!=', 'COMPLETED')
                ->update(['status' => 'COMPLETED', 'completed_at' => now(), 'gateway_response' => json_encode($response)]);
            if ($won === 1) {
                $tx->refresh();
                DB::transaction(fn () => $this->activate($tx));
            }
            return 'COMPLETED';
        }

        if (in_array($status, ['cancelled', 'canceled', 'failed', 'expired'], true)) {
            PaymentTransaction::where('id', $tx->id)->where('status', 'PENDING')->update(['status' => 'FAILED']);
            return 'FAILED';
        }
        return $tx->status;
    }

    private function activate(PaymentTransaction $tx): void
    {
        if ($tx->type === 'subscription') {
            $meta = json_decode((string) $tx->payload, true) ?: [];
            $pack = Pack::find($tx->related_id);
            if (!empty($meta['passage_de'])) {
                // Passage à la formule supérieure : même période, nouvelle formule.
                Abonnement::where('id', $meta['passage_de'])->where('idUser', $tx->user_id)->update(['typePack' => $tx->related_id]);
                Log::info('Passage de formule activé', ['transaction' => $tx->id, 'abonnement' => $meta['passage_de']]);
                return;
            }
            $mois = max(1, (int) ($meta['mois'] ?? 0));
            // Renouvellement : la nouvelle période commence à la fin de l'abonnement en cours, s'il y en a un.
            $current = Abonnement::where('idUser', $tx->user_id)->where('dateFin', '>=', now())
                ->where(fn ($q) => $q->where('stop', false)->orWhereNull('stop'))->max('dateFin');
            $start = $current ? Carbon::parse($current) : now();
            Abonnement::create([
                'idUser' => $tx->user_id,
                'typePack' => $tx->related_id,
                'dateDebut' => $start->copy(),
                'dateFin' => !empty($meta['mois']) ? $start->copy()->addMonths($mois) : self::endOf($start->copy(), $pack),
                'stop' => false,
                'modeEssaie' => false,
                'transaction_id' => $tx->id,
                'mois' => $mois,
                'montant' => (int) $tx->amount,
            ]);
        } elseif ($tx->type === 'formation') {
            // Colonnes réelles de formationtickets : idTransaction, dateTicket, statut (l'ancien code écrivait
            // transaction_id / status, inexistants : le ticket d'une formation payée n'était jamais créé).
            if (!DB::table('formationtickets')->where('idTransaction', $tx->reference)->exists()) {
                DB::table('formationtickets')->insert(['user_id' => $tx->user_id, 'formation_id' => $tx->related_id,
                    'idTransaction' => $tx->reference, 'dateTicket' => now(), 'statut' => 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        Log::info('Paiement PayPlus activé', ['transaction' => $tx->id, 'type' => $tx->type, 'user' => $tx->user_id]);
    }

    /** Fin de période d'une formule : « nombre » unités de « modalite » (Jour, Semaine, Mois, An). */
    public static function endOf(Carbon $start, ?Pack $pack): Carbon
    {
        $n = max(1, (int) ($pack->nombre ?? 1));
        return match (mb_strtolower(trim((string) ($pack->modalite ?? 'mois')))) {
            'jour', 'jours' => $start->addDays($n),
            'semaine', 'semaines' => $start->addWeeks($n),
            'an', 'ans', 'année', 'années', 'annee', 'annees' => $start->addYears($n),
            default => $start->addMonths($n),
        };
    }
}
