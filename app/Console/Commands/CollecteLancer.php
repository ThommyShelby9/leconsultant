<?php

namespace App\Console\Commands;

use App\Services\Collecte\Collecteur;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Collecte des avis sur les sources actives (planifiée 3 fois par jour) ; résultats proposés à l'approbation. */
class CollecteLancer extends Command
{
    protected $signature = 'collecte:lancer {--source= : identifiant d\'une source} {--limite=30 : avis lus au plus par source} {--publier : publier ensuite les offres qui passent le contrôle qualité}';
    protected $description = 'Cherche les nouveaux appels d\'offres sur les sources et les propose à l\'approbation.';

    public function handle(Collecteur $collecteur): int
    {
        $sources = DB::table('collecte_sources')->where('actif', true)->where('type', '!=', 'journal')->when($this->option('source'), fn ($q, $id) => $q->where('id', $id))->get();
        foreach ($sources as $src) {
            $s = $collecteur->source($src, (int) $this->option('limite'));
            $this->line("{$src->nom} : {$s['trouves']} lien(s), {$s['nouveaux']} nouvelle(s) offre(s) proposée(s), {$s['erreurs']} erreur(s)");
        }
        if ($this->option('publier')) {
            // Publication automatique demandée par le client (29/11/2026) : seuls les avis complets et sûrs ; le reste attend une relecture.
            $this->call('collecte:doublons');
            $this->call('collecte:publier');
        }
        return self::SUCCESS;
    }
}
