<?php

namespace App\Services\Prospection;

use Illuminate\Support\Facades\DB;

/**
 * Doublons du registre des entreprises (03/12/2026) : les noms identiques une fois normalisés sont fusionnés
 * automatiquement ; les noms proches (faute de frappe, mot en plus) sont proposés à l'équipe, qui fusionne ou les
 * déclare différents.
 */
class Doublons
{
    private const RANG = ['inscrit' => 6, 'envoye' => 5, 'pret' => 4, 'desinscrit' => 3, 'nouveau' => 2, 'rejete' => 1];

    /** Recalcule les clés et fusionne les entreprises qui partagent la même. @return int fiches fusionnées */
    public function automatique(): int
    {
        $n = 0;
        // Noms pollués (adresse, téléphone, e-mail collés au nom) : nettoyés ; un fragment sans nom d'entreprise est supprimé.
        foreach (DB::table('prospects')->get(['id', 'raison_sociale']) as $p) {
            $propre = Collecte::nettoyer($p->raison_sociale);
            if ($propre === '' && !DB::table('prospect_envois')->where('prospect_id', $p->id)->exists()) {
                DB::table('prospect_marches')->where('prospect_id', $p->id)->delete();
                DB::table('prospects')->where('id', $p->id)->delete();
            } elseif ($propre !== '' && $propre !== $p->raison_sociale) {
                DB::table('prospects')->where('id', $p->id)->update(['raison_sociale' => mb_substr($propre, 0, 255)]);
            }
        }
        $groupes = DB::table('prospects')->get(['id', 'raison_sociale', 'cle'])->groupBy(fn ($p) => Collecte::cle($p->raison_sociale) ?: $p->cle);
        $aChanger = [];
        foreach ($groupes as $cle => $liste) {
            $ids = $liste->pluck('id')->all();
            $garde = $this->choisir($ids);
            foreach (array_diff($ids, [$garde]) as $autre) {
                $this->fusionner($garde, $autre);
                $n++;
            }
            if ($liste->firstWhere('id', $garde)->cle !== $cle) {
                $aChanger[$garde] = (string) $cle;
            }
        }
        // Nouvelles clés en deux temps : une clé libérée par une fiche peut être celle d'une autre (index unique).
        foreach ($aChanger as $id => $cle) {
            DB::table('prospects')->where('id', $id)->update(['cle' => '~' . $id]);
        }
        foreach ($aChanger as $id => $cle) {
            DB::table('prospects')->where('id', $id)->update(['cle' => $cle]);
        }
        return $n;
    }

    /** Fiche à conserver : client, puis contactée, puis avec e-mail, puis ajoutée par l'équipe, puis la plus de marchés. */
    public function choisir(array $ids): int
    {
        return (int) DB::table('prospects')->whereIn('id', $ids)->get()->sortByDesc(fn ($p) => [self::RANG[$p->statut] ?? 0, $p->email ? 1 : 0,
            $p->origine === 'equipe' ? 1 : 0, $p->nb_marches, -$p->id])->first()->id;
    }

    /** Fusionne $autre dans $garde : marchés, envois et coordonnées manquantes ; $autre est supprimée. */
    public function fusionner(int $garde, int $autre): void
    {
        if ($garde === $autre) {
            return;
        }
        DB::transaction(function () use ($garde, $autre) {
            $g = DB::table('prospects')->lockForUpdate()->find($garde);
            $a = DB::table('prospects')->lockForUpdate()->find($autre);
            if (!$g || !$a) {
                return;
            }
            foreach (DB::table('prospect_marches')->where('prospect_id', $autre)->get() as $m) {
                DB::table('prospect_marches')->insertOrIgnore(['prospect_id' => $garde] + collect((array) $m)->except(['id', 'prospect_id'])->all());
            }
            DB::table('prospect_marches')->where('prospect_id', $autre)->delete();
            DB::table('prospect_envois')->where('prospect_id', $autre)->update(['prospect_id' => $garde]);
            $statut = (self::RANG[$a->statut] ?? 0) > (self::RANG[$g->statut] ?? 0) ? $a->statut : $g->statut;
            $dernier = DB::table('prospect_marches')->where('prospect_id', $garde)->orderByDesc('date_marche')->first();
            DB::table('prospects')->where('id', $garde)->update([
                'email' => $g->email ?: $a->email, 'telephone' => $g->telephone ?: $a->telephone, 'nature' => $g->nature ?: $a->nature,
                'premier_envoi_le' => $g->premier_envoi_le ?: $a->premier_envoi_le, 'relance_le' => $g->relance_le ?: $a->relance_le,
                'clic_le' => $g->clic_le ?: $a->clic_le, 'user_id' => $g->user_id ?: $a->user_id, 'statut' => $statut,
                'nb_marches' => DB::table('prospect_marches')->where('prospect_id', $garde)->count(),
                'dernier_objet' => $dernier->objet ?? $g->dernier_objet, 'derniere_autorite' => $dernier->autorite ?? $g->derniere_autorite,
                'dernier_marche_le' => $dernier->date_marche ?? $g->dernier_marche_le, 'updated_at' => now(),
            ]);
            DB::table('prospects_distincts')->where('a_id', $autre)->orWhere('b_id', $autre)->delete();
            DB::table('prospects')->where('id', $autre)->delete();
        });
    }

    /**
     * Doublons possibles : clés très proches (faute de frappe) ou l'une prolongeant l'autre de peu (mot ajouté),
     * hors paires déjà déclarées différentes. @return array<int,array{0:object,1:object}>
     */
    public function possibles(int $max = 100): array
    {
        $rows = DB::table('prospects')->get(['id', 'raison_sociale', 'cle', 'email', 'telephone', 'nb_marches', 'statut', 'origine'])->filter(fn ($p) => strlen($p->cle) >= 6)->values();
        $ignores = DB::table('prospects_distincts')->get()->map(fn ($r) => min($r->a_id, $r->b_id) . '-' . max($r->a_id, $r->b_id))->flip();
        $paires = [];
        $n = $rows->count();
        for ($i = 0; $i < $n && count($paires) < $max; $i++) {
            $a = $rows[$i];
            for ($j = $i + 1; $j < $n; $j++) {
                $b = $rows[$j];
                $la = strlen($a->cle);
                $lb = strlen($b->cle);
                if (abs($la - $lb) > 8) {
                    continue;
                }
                $proche = abs($la - $lb) <= 2 && levenshtein($a->cle, $b->cle) <= max(1, intdiv(min($la, $lb), 8));
                $prolonge = min($la, $lb) >= 8 && (str_starts_with($a->cle, $b->cle) || str_starts_with($b->cle, $a->cle));
                if (($proche || $prolonge) && !isset($ignores[min($a->id, $b->id) . '-' . max($a->id, $b->id)])) {
                    $paires[] = [$a, $b];
                }
            }
        }
        return $paires;
    }
}
