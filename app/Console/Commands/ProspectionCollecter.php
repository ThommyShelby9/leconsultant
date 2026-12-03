<?php

namespace App\Console\Commands;

use App\Services\Prospection\Collecte;
use Illuminate\Console\Command;

/** Recueille les entreprises titulaires et attributaires de marchés publics (portail national). */
class ProspectionCollecter extends Command
{
    protected $signature = 'prospection:collecter {--pages=40 : pages de 50 avis par source}';
    protected $description = 'Recueille les entreprises des marchés publics (attributions, titulaires) pour la prospection.';

    public function handle(Collecte $collecte, \App\Services\Prospection\Doublons $doublons): int
    {
        $st = $collecte->lancer((int) $this->option('pages'));
        $fusions = $doublons->automatique();
        $this->info("Entreprises lues : {$st['entreprises']} · nouvelles : {$st['nouvelles']} · marchés ajoutés : {$st['marches']} · doublons fusionnés : {$fusions}");
        return self::SUCCESS;
    }
}
