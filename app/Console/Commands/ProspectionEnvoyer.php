<?php

namespace App\Console\Commands;

use App\Services\Prospection\Envoi;
use Illuminate\Console\Command;

/**
 * Envoie les e-mails de prospection, répartis sur la journée (8 h - 17 h, heure du Bénin), sans dépasser le plafond
 * quotidien ; note d'abord les prospects devenus clients.
 */
class ProspectionEnvoyer extends Command
{
    protected $signature = 'prospection:envoyer {--max=2 : e-mails au plus par passage} {--dry : affiche sans envoyer}';
    protected $description = 'Envoie les e-mails de prospection (premier message et relance), dans la limite quotidienne.';

    public function handle(Envoi $envoi): int
    {
        $conv = $envoi->conversions();
        $heure = (int) now('Africa/Porto-Novo')->format('G');
        if (!$this->option('dry') && ($heure < 8 || $heure >= 17)) {
            return self::SUCCESS;
        }
        $st = $envoi->lancer((int) $this->option('max'), (bool) $this->option('dry'));
        foreach ($st['details'] as $d) {
            $this->line($d);
        }
        $this->info("Envoyés : {$st['envoyes']} · échecs : {$st['echecs']} · devenus clients : {$conv} · envoyés aujourd'hui : {$envoi->envoyesAujourdhui()}");
        return self::SUCCESS;
    }
}
