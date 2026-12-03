<?php

namespace App\Console\Commands;

use App\Services\Prospection\Doublons;
use Illuminate\Console\Command;

/** Fusionne les entreprises du registre dont le nom normalisé est identique ; compte les doublons possibles. */
class ProspectionDoublons extends Command
{
    protected $signature = 'prospection:doublons';
    protected $description = 'Fusionne les doublons évidents du registre des entreprises (prospection).';

    public function handle(Doublons $doublons): int
    {
        $n = $doublons->automatique();
        $this->info("Fiches fusionnées : {$n} · doublons possibles à vérifier : " . count($doublons->possibles()));
        return self::SUCCESS;
    }
}
