<?php

namespace App\Console\Commands;

use App\Models\PaymentTransaction;
use App\Services\PaymentFinalizer;
use Illuminate\Console\Command;

/**
 * Paiements abandonnés (03/12/2026) : une facture PayPlus expire au bout d'une heure, mais la transaction restait
 * « En attente » pour toujours. Passé l'expiration, l'état est redemandé à PayPlus : payée → activée (rappel perdu),
 * échouée → échouée, toujours impayée → « Expiré ».
 */
class PaiementsExpirer extends Command
{
    protected $signature = 'paiements:expirer {--dry : affiche sans rien modifier}';
    protected $description = 'Clôt les paiements PayPlus abandonnés après leur expiration (vérifiés auprès de PayPlus).';

    public function handle(PaymentFinalizer $finalizer): int
    {
        $st = ['payes' => 0, 'echoues' => 0, 'expires' => 0];
        $liste = PaymentTransaction::where('status', 'PENDING')
            ->where(fn ($q) => $q->where('expires_at', '<', now()->subMinutes(15))
                ->orWhere(fn ($w) => $w->whereNull('expires_at')->where('created_at', '<', now()->subHours(2))))
            ->orderBy('created_at')->limit(200)->get();
        foreach ($liste as $tx) {
            if ($this->option('dry')) {
                $this->line("{$tx->reference} ({$tx->amount} F, {$tx->created_at}) : à vérifier");
                continue;
            }
            $etat = rescue(fn () => $finalizer->verifyAndActivate($tx), $tx->status, false);
            if ($etat === 'COMPLETED') {
                $st['payes']++;
            } elseif ($etat === 'FAILED') {
                $st['echoues']++;
            } elseif (PaymentTransaction::where('id', $tx->id)->where('status', 'PENDING')->update(['status' => 'EXPIRED'])) {
                $st['expires']++;
            }
        }
        $this->info(($this->option('dry') ? $liste->count() . ' paiement(s) à vérifier' : "Payés (rappel perdu) : {$st['payes']} · échoués : {$st['echoues']} · expirés : {$st['expires']}"));
        return self::SUCCESS;
    }
}
