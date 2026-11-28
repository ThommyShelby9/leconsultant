<?php

namespace App\Console\Commands;

use App\Services\Collecte\Doublons;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Second contrôle des doublons : les propositions en attente sont comparées de nouveau aux offres en ligne
 * (une offre a pu être saisie à la main, ou arriver d'une autre source, après la collecte).
 */
class CollecteDoublons extends Command
{
    protected $signature = 'collecte:doublons';
    protected $description = 'Recherche les doublons parmi les offres collectées en attente d\'approbation.';

    public function handle(Doublons $doublons): int
    {
        $certains = $probables = 0;
        foreach (DB::table('offres_proposees')->where('statut', 'en_attente')->whereNull('doublon_offre_id')->get() as $p) {
            $d = json_decode($p->donnees, true) ?: [];
            $v = $doublons->verifier($d + ['titre' => $p->titre], $p->id);
            if (!$v || !$v['offre_id']) {
                continue; // seuls les rapprochements avec une offre en ligne sont reportés ici
            }
            $modificatif = !empty($d['modificatif']);
            $certain = $v['niveau'] === 'certain' && !$modificatif;
            DB::table('offres_proposees')->where('id', $p->id)->update([
                'statut' => $certain ? 'doublon' : 'en_attente', 'doublon_offre_id' => $v['offre_id'], 'doublon_score' => $v['score'],
                'doublon_motif' => $modificatif ? 'Addendum / rectificatif de l\'offre en ligne (' . $v['motif'] . ')' : ($certain ? 'Doublon : ' : 'Doublon probable : ') . $v['motif'],
                'updated_at' => now(),
            ]);
            $certain ? $certains++ : $probables++;
        }
        $this->line("{$certains} doublon(s) écarté(s), {$probables} doublon(s) probable(s) signalé(s).");
        return self::SUCCESS;
    }
}
