<?php

namespace App\Console\Commands;

use App\Services\Prospection\Enrichissement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Recherche sur le web le contact des entreprises à prospecter, les plus récemment titulaires d'abord. */
class ProspectionEnrichir extends Command
{
    protected $signature = 'prospection:enrichir {--max= : nombre d\'entreprises (défaut : réglage recherches_par_jour)} {--id= : une seule entreprise}';
    protected $description = 'Recherche le contact professionnel des entreprises à prospecter (Brave Search + site de l\'entreprise).';

    public function handle(Enrichissement $enr): int
    {
        if (!$enr->disponible()) {
            $this->warn('Recherche indisponible : clé Brave Search absente (PROSPECTION_BRAVE_KEY) ou plafond mensuel atteint.');
            return self::SUCCESS;
        }
        $max = (int) ($this->option('max') ?: config('prospection.recherches_par_jour'));
        $liste = DB::table('prospects')->when($this->option('id'), fn ($q, $id) => $q->where('id', $id), fn ($q) => $q->where('enrichissement', 'a_faire')
            ->whereNotExists(fn ($e) => $e->selectRaw('1')->from('users')->whereRaw('users.nomSociete is not null')->whereRaw("upper(users.nomSociete) = upper(prospects.raison_sociale)")))
            ->orderByDesc('dernier_marche_le')->orderByDesc('nb_marches')->limit($max)->get();
        $st = ['trouve' => 0, 'introuvable' => 0, 'erreur' => 0];
        foreach ($liste as $p) {
            if (!$enr->disponible()) {
                break;
            }
            $etat = $enr->enrichir($p);
            $st[$etat]++;
            $this->line("{$p->raison_sociale} : {$etat}");
        }
        $this->info("Contacts trouvés : {$st['trouve']} · introuvables : {$st['introuvable']} · erreurs : {$st['erreur']}");
        return self::SUCCESS;
    }
}
