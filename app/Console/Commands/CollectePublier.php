<?php

namespace App\Console\Commands;

use App\Services\Collecte\PublicationAuto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Publie les offres collectées qui passent le contrôle qualité ; les autres restent à relire dans l'administration. */
class CollectePublier extends Command
{
    protected $signature = 'collecte:publier {--simulation : compter sans rien publier}';
    protected $description = 'Publie les offres collectées complètes, ouvertes, non doublons, avec une autorité reconnue.';

    public function handle(PublicationAuto $pub): int
    {
        $admin = DB::table('administrateurs')->where('role', 1)->orderBy('id')->value('id');
        $r = $pub->executer((bool) $this->option('simulation'), $admin);
        $this->line(($this->option('simulation') ? 'Simulation : ' : '') . "{$r['publiees']} offre(s) publiée(s), {$r['addenda']} addendum(s) appliqué(s).");
        foreach ($r['a_relire'] as $motif => $n) {
            $this->line("  à relire : {$n} — {$motif}");
        }
        return self::SUCCESS;
    }
}
