<?php

namespace App\Console\Commands;

use App\Services\Prospection\Suivi;
use Illuminate\Console\Command;

/** Récupère chez Brevo l'état des e-mails de prospection (remis, ouvert, cliqué, rejeté, spam). */
class ProspectionSuivi extends Command
{
    protected $signature = 'prospection:suivi {--jours=30}';
    protected $description = 'Met à jour le suivi Brevo des e-mails de prospection.';

    public function handle(Suivi $suivi): int
    {
        $st = $suivi->actualiser((int) $this->option('jours'));
        $this->info("E-mails suivis : {$st['suivis']} · erreurs : {$st['erreurs']}");
        return self::SUCCESS;
    }
}
