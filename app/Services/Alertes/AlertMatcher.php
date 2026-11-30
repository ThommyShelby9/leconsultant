<?php

namespace App\Services\Alertes;

use Illuminate\Support\Str;

/**
 * Une offre correspond-elle à une alerte ? Chaque critère renseigné doit être satisfait (ET entre critères,
 * OU à l'intérieur d'un critère) ; un critère vide ne filtre rien.
 *  - domaines : domaine d'activité de l'offre (domaine_activity) ;
 *  - marches  : un des types de marché de l'offre (offre_type) ;
 *  - ac       : autorité contractante ; sources : source de publication ;
 *  - localites: zone (une offre sans zone publiée n'est pas écartée, comme pour le montant) ;
 *  - mots_cles: au moins un mot-clé (séparés par des virgules) présent dans le titre, sans tenir compte des accents ;
 *  - natures, procedures, portees, financements : catégories du code des marchés publics (MarchesPublics) ;
 *  - montant_min : montant estimé minimum (une offre sans montant publié n'est pas écartée) ; mpme_seulement.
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
        // Zone : une alerte sur un département couvre aussi les offres situées dans ses communes ;
        // une offre sans zone publiée (souvent nationale) n'est pas écartée.
        static $parents = null;
        $parents ??= \Illuminate\Support\Facades\DB::table('localites')->whereNotNull('parent_id')->pluck('parent_id', 'id')->map(fn ($v) => (int) $v)->all();
        $zone = (int) ($offre->localite_id ?? 0);
        if ($zone > 0 && ($l = $ids($alerte->localites ?? null)) && !in_array($zone, $l, true) && !in_array($parents[$zone] ?? -1, $l, true)) {
            return false;
        }
        if (($s = $ids($alerte->sources ?? null)) && !in_array((int) ($offre->source_id ?? 0), $s, true)) {
            return false;
        }
        // Critères du code des marchés publics (listes de clés texte).
        $keys = fn ($v) => array_values(array_filter((array) (is_string($v) ? (json_decode($v, true) ?? []) : ($v ?? []))));
        foreach (['natures' => 'nature', 'procedures' => 'procedure', 'portees' => 'portee', 'financements' => 'financement_type'] as $crit => $col) {
            if (($k = $keys($alerte->$crit ?? null)) && !in_array((string) ($offre->$col ?? ''), $k, true)) {
                return false;
            }
        }
        // Montant minimum : seulement si l'offre publie un montant estimé (sinon elle n'est pas écartée).
        if (!empty($alerte->montant_min) && !empty($offre->montant_estime) && (int) $offre->montant_estime < (int) $alerte->montant_min) {
            return false;
        }
        if (!empty($alerte->mpme_seulement) && empty($offre->reserve_mpme)) {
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
