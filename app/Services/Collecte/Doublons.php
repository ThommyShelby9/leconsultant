<?php

namespace App\Services\Collecte;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Contrôle des doublons, indépendant de l'extraction. Un même avis peut arriver par plusieurs canaux (portail national,
 * site de l'autorité, journal papier, saisie manuelle) avec des écritures différentes. Comparaison avec les offres
 * déjà en ligne et les propositions en cours, sur quatre signaux :
 *  - référence normalisée (sans espaces, accents, ponctuation ni « N° ») : identique = doublon certain ;
 *  - titre : ressemblance des mots significatifs (coefficient de Dice) et des trigrammes de caractères (fautes d'OCR) ;
 *  - autorité contractante : nom ou sigle ;
 *  - date limite de dépôt.
 * Verdict : « certain » (la proposition est classée doublon) ou « probable » (elle reste à approuver, avec un avertissement).
 */
class Doublons
{
    private const MOTS_VIDES = ['de', 'des', 'du', 'la', 'le', 'les', 'l', 'd', 'et', 'en', 'a', 'au', 'aux', 'pour', 'par', 'sur', 'dans', 'un', 'une',
        'avis', 'appel', 'offres', 'offre', 'relatif', 'relative', 'cadre', 'projet', 'lot', 'lots', 'compte', 'benin', 'republique'];

    /**
     * @param  array  $d  champs extraits (titre, reference, autorite, date_limite)
     * @return array{niveau: string, score: int, offre_id: ?int, proposee_id: ?int, motif: string}|null
     */
    public function verifier(array $d, ?int $exclureProposee = null): ?array
    {
        $titre = (string) ($d['titre'] ?? '');
        if ($titre === '') {
            return null;
        }
        $ref = self::reference($d['reference'] ?? null);
        $date = self::date($d['date_limite'] ?? null);
        $meilleur = null;

        foreach ($this->candidats() as $c) {
            if ($c->genre === 'proposee' && $exclureProposee && (int) $c->id === $exclureProposee) {
                continue;
            }
            $v = $this->comparer($titre, $ref, $date, $d['autorite'] ?? null, $c);
            if ($v && (!$meilleur || $v['score'] > $meilleur['score'])) {
                $meilleur = $v + ['offre_id' => $c->genre === 'offre' ? (int) $c->id : null, 'proposee_id' => $c->genre === 'proposee' ? (int) $c->id : null];
            }
        }
        return $meilleur;
    }

    /** Offres en ligne ou récentes et propositions en cours ; présélection large par SQL, décision en PHP. */
    private function candidats(): array
    {
        $offres = DB::table('offres')->leftJoin('autorites', 'autorites.id', '=', 'offres.ac_id')
            ->where(fn ($q) => $q->where('offres.dateExpiration', '>=', now()->subDays(45)->toDateString())->orWhere('offres.created_at', '>=', now()->subDays(90)))
            ->get(['offres.id', 'offres.titre', 'offres.reference', 'offres.dateExpiration as date_limite', 'autorites.name as autorite', 'autorites.abreviation as sigle'])
            ->map(fn ($o) => (object) ((array) $o + ['genre' => 'offre']));
        $proposees = DB::table('offres_proposees')->whereIn('statut', ['en_attente', 'approuvee'])->where('created_at', '>=', now()->subDays(90))
            ->get(['id', 'titre', 'donnees'])
            ->map(function ($p) {
                $d = json_decode($p->donnees, true) ?: [];
                return (object) ['genre' => 'proposee', 'id' => $p->id, 'titre' => $p->titre, 'reference' => $d['reference'] ?? null,
                    'date_limite' => $d['date_limite'] ?? null, 'autorite' => $d['autorite'] ?? null, 'sigle' => null];
            });
        return $offres->concat($proposees)->all();
    }

    private function comparer(string $titre, ?string $ref, ?string $date, ?string $autorite, object $c): ?array
    {
        $refC = self::reference($c->reference);
        if ($ref && $refC && $ref === $refC) {
            return ['niveau' => 'certain', 'score' => 100, 'motif' => 'Même référence'];
        }
        $simTitre = self::ressemblance($titre, (string) $c->titre);
        $memeDate = $date && $date === self::date($c->date_limite);
        $memeAc = self::memeAutorite($autorite, $c->autorite, $c->sigle);
        $refsDifferentes = $ref && $refC && $ref !== $refC && similar_text($ref, $refC) / max(strlen($ref), strlen($refC)) < 0.8;

        $score = (int) round($simTitre * 70 + ($memeDate ? 15 : 0) + ($memeAc ? 15 : 0));
        if ($refsDifferentes) {
            $score -= 25; // deux références nettement différentes : sans doute deux marchés distincts (lots, relances)
        }
        $pct = (int) round($simTitre * 100);
        $details = "titre semblable à {$pct} %" . ($memeDate ? ', même date limite' : '') . ($memeAc ? ', même autorité' : '');
        if ($score >= 90 && $simTitre >= 0.85) {
            return ['niveau' => 'certain', 'score' => min($score, 99), 'motif' => ucfirst($details)];
        }
        if ($score >= 65 && $simTitre >= 0.6) {
            return ['niveau' => 'probable', 'score' => $score, 'motif' => ucfirst($details)];
        }
        return null;
    }

    /** Moyenne de la ressemblance par mots (Dice) et par trigrammes de caractères (tolère les fautes d'OCR). */
    public static function ressemblance(string $a, string $b): float
    {
        $ma = self::mots($a);
        $mb = self::mots($b);
        if (!$ma || !$mb) {
            return 0.0;
        }
        $mots = 2 * count(array_intersect($ma, $mb)) / (count($ma) + count($mb));
        $ta = self::trigrammes(implode(' ', $ma));
        $tb = self::trigrammes(implode(' ', $mb));
        $tri = ($ta && $tb) ? 2 * count(array_intersect_key($ta, $tb)) / (count($ta) + count($tb)) : 0.0;
        return ($mots + $tri) / 2;
    }

    public static function reference(?string $ref): ?string
    {
        if (!$ref) {
            return null;
        }
        // Le préfixe « N° », « Réf. », « Numéro » est retiré avant la translittération (qui supprime le « ° »).
        $r = preg_replace('/^\s*(?:n\s*[°º]|no\b|num[ée]ro|r[ée]f(?:[ée]rence)?)\s*\.?\s*:?\s*/iu', '', $ref);
        $r = strtoupper(Str::ascii($r));
        $r = preg_replace('/[^A-Z0-9]/', '', $r);
        return strlen($r) >= 6 && !ctype_digit($r) ? $r : null; // un nombre seul (numéro interne d'un site) n'identifie pas un avis
    }

    private static function memeAutorite(?string $a, ?string $nom, ?string $sigle): bool
    {
        if (!$a || (!$nom && !$sigle)) {
            return false;
        }
        $na = ' ' . implode(' ', self::mots($a)) . ' ';
        if ($sigle && strlen(trim($sigle)) >= 3 && str_contains(strtolower(' ' . Str::ascii($a) . ' '), ' ' . strtolower(Str::ascii(trim($sigle))) . ' ')) {
            return true;
        }
        return $nom && self::ressemblance($a, $nom) >= 0.7 || ($nom && str_contains($na, ' ' . implode(' ', self::mots($nom)) . ' '));
    }

    private static function mots(string $s): array
    {
        $s = strtolower(Str::ascii($s));
        $mots = preg_split('/[^a-z0-9]+/', $s, -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_unique(array_filter($mots, fn ($m) => (strlen($m) >= 3 || ctype_digit($m)) && !in_array($m, self::MOTS_VIDES, true))));
    }

    private static function trigrammes(string $s): array
    {
        $s = '  ' . $s . ' ';
        $out = [];
        for ($i = 0, $n = strlen($s) - 2; $i < $n; $i++) {
            $out[substr($s, $i, 3)] = true;
        }
        return $out;
    }

    private static function date($v): ?string
    {
        if (!$v) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($v)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
