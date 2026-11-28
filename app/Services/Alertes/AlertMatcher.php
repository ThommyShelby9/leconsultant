<?php

namespace App\Services\Alertes;

use Illuminate\Support\Str;

/**
 * Une offre correspond-elle à une alerte ? Chaque critère renseigné doit être satisfait (ET entre critères,
 * OU à l'intérieur d'un critère) ; un critère vide ne filtre rien.
 *  - domaines : domaine d'activité de l'offre (domaine_activity) ;
 *  - marches  : un des types de marché de l'offre (offre_type) ;
 *  - ac       : autorité contractante ; localites : zone ; sources : source de publication ;
 *  - mots_cles: au moins un mot-clé (séparés par des virgules) présent dans le titre, sans tenir compte des accents.
 */
class AlertMatcher
{
    /** @param object $offre ligne offres ; @param int[] $marches types de marché de l'offre */
    public function matches(object $offre, array $marches, object $alerte): bool
    {
        $ids = fn ($v) => array_values(array_filter(array_map('intval', (array) (is_string($v) ? (json_decode($v, true) ?? []) : ($v ?? [])))));

        if (($d = $ids($alerte->domaine_activity)) && !in_array((int) $offre->domaine_activity, $d, true)) {
            return false;
        }
        if (($m = $ids($alerte->marches)) && !array_intersect($m, array_map('intval', $marches))) {
            return false;
        }
        if (($a = $ids($alerte->ac)) && !in_array((int) $offre->ac_id, $a, true)) {
            return false;
        }
        if (($l = $ids($alerte->localites ?? null)) && !in_array((int) ($offre->localite_id ?? 0), $l, true)) {
            return false;
        }
        if (($s = $ids($alerte->sources ?? null)) && !in_array((int) ($offre->source_id ?? 0), $s, true)) {
            return false;
        }
        $mots = array_filter(array_map(fn ($w) => self::norm($w), explode(',', (string) ($alerte->mots_cles ?? ''))));
        if ($mots) {
            $titre = self::norm($offre->titre . ' ' . ($offre->reference ?? ''));
            foreach ($mots as $w) {
                if (str_contains($titre, $w)) {
                    return true;
                }
            }
            return false;
        }
        return true;
    }

    public static function norm(string $s): string
    {
        return trim(mb_strtolower(Str::ascii($s)));
    }
}
