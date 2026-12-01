<?php

namespace App\Services\Collecte;

use App\Services\Ia\ClaudeClient;
use App\Support\MarchesPublics;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Extraction des champs d'un avis d'appel d'offres (code des marchés publics, loi 2020-26 art. 29 et 48).
 *  - sansIa : repérage par le vocabulaire réglementaire et des expressions régulières (gratuit, instantané) ;
 *  - avecIa : Claude remplit un formulaire structuré (champs, listes fermées) à partir du texte de l'avis.
 * Retourne [donnees, confiance 0-100]. Rien n'est publié sans approbation humaine.
 */
class Extracteur
{
    public function __construct(private ClaudeClient $claude) {}

    /** Objet du marché : « Objet : … », sinon l'intitulé « … portant / relatif à / pour + acquisition, travaux, recrutement… ». */
    private static function titre(string $t): ?string
    {
        if (preg_match('/objet\s*(?:du\s+march[ée]|de\s+l.avis)?\s*:\s*(.{15,300}?)(?:\n\s*\n|\.\s|$)/isu', $t, $m)) {
            return self::propre($m[1]);
        }
        $verbes = 'acquisition|fourniture|travaux|r[ée]alisation|construction|recrutement|prestations?|entretien|r[ée]habilitation|r[ée]fection|am[ée]nagement|s[ée]lection|location|maintenance|[ée]laboration|audit|achat|mise\s+en\s+place|[ée]tudes?|contr[ôo]le|suivi|gardiennage|nettoyage|impression|confection|installation|equipement|[ée]quipement';
        if (preg_match('/(?:portant|relatif\s+[àa]|relative\s+[àa]|pour\s+(?:la|le|les|l.))\s*((?:' . $verbes . ')\b.{10,280}?)(?:\n\s*\n|\.\s|$)/isu', $t, $m)) {
            return self::propre($m[1]);
        }
        return null;
    }

    /** Remet un intitulé en casse de phrase (les journaux l'impriment souvent en capitales) et sur une ligne. */
    public static function propre(string $s): string
    {
        $s = trim(preg_replace('/\s+/u', ' ', $s), " .:;,-");
        if (mb_strtoupper($s) === $s) {
            $s = mb_strtoupper(mb_substr($s, 0, 1)) . mb_strtolower(mb_substr($s, 1));
            $s = preg_replace_callback('/\b(onip|sbee|soneb|armp|prmp|boad|bad|uemoa|ong|bm)\b/u', fn ($x) => mb_strtoupper($x[1]), $s);
        }
        return mb_substr($s, 0, 300);
    }

    /** @return array{0: array, 1: int} */
    public function sansIa(string $texte, ?string $titre = null): array
    {
        $t = preg_replace('/[ \t\x{00A0}]+/u', ' ', $texte);
        $n = self::norm($t);
        $d = [];

        $d['titre'] = $titre ?: self::titre($t);
        // Addendum, rectificatif, report : modification d'un avis déjà paru (à rapprocher de l'offre existante).
        $d['modificatif'] = (bool) preg_match('/\baddendum\b|\brectificatif\b|avis\s+modificatif|communiqu[ée]\s+(?:de\s+)?(?:report|modificatif|prorogation)|report\s+de\s+(?:la\s+)?date|prorogation\s+(?:de\s+)?(?:la\s+)?date/iu', $t);
        $d['procedure'] = self::premier($n, [
            'demande de cotation' => 'dc', 'demande de renseignements et de prix' => 'drp', ' drp ' => 'drp',
            'manifestation d\'interet' => 'ami', 'manifestations d\'interet' => 'ami', 'demande de propositions' => 'dp',
            'deux etapes' => 'aoo_2e', 'prequalification' => 'aoo_preq', 'avec concours' => 'concours',
            'appel d\'offres restreint' => 'aor', 'avis general de passation' => 'agpm', 'gre a gre' => 'gre_a_gre', 'entente directe' => 'gre_a_gre',
            'appel d\'offres ouvert' => 'aoo', 'aaoo' => 'aoo', 'aooi' => 'aoo', 'aoon' => 'aoo', 'appel d\'offres' => 'aoo',
        ]);
        $d['portee'] = str_contains($n, 'international') ? 'international' : (str_contains($n, 'national') ? 'national' : null);
        $d['nature'] = self::premier($n, [
            'consultant individuel' => 'pi_individuel', 'prestations intellectuelles' => 'pi_cabinet', 'recrutement d\'un cabinet' => 'pi_cabinet',
            'travaux' => 'travaux', 'fourniture' => 'fournitures', 'acquisition' => 'fournitures', 'prestation de services' => 'services', 'services' => 'services',
        ]);
        $d['reference'] = self::reference($t);
        // « Date de cloture 03-12-2026 » (fiche des avis SONEB) : champ explicite, prioritaire sur le texte de l'avis (01/12/2026 :
        // 15 avis SONEB restés « Date limite non lue », la date du DAO étant souvent manuscrite).
        $d['date_limite'] = self::dateApres($t, 'date\s+de\s+cl[oô]ture')
            ?? self::dateApres($t, '(?:date\s+limite|au\s+plus\s+tard|avant\s+le|d[ée]p[oô]t\s+des\s+offres)');
        $d['date_ouverture'] = self::dateApres($t, 'ouverture\s+des\s+(?:plis|offres)');
        // Heure limite : celle qui suit la date limite (« au plus tard le 10/12/2026 à 10 h 00 »), pas la première heure du texte.
        if (preg_match('/(?:date\s+limite|au\s+plus\s+tard|avant\s+le|d[ée]p[oô]t\s+des\s+offres)/iu', $t, $p, PREG_OFFSET_CAPTURE)
            && preg_match('/\b([01]?\d|2[0-3])\s*(?:h|heures?|:)\s*([0-5]\d)?(?!\d)/iu', substr($t, $p[0][1], 220), $m)) {
            $d['heure_limite'] = sprintf('%02d:%02d', (int) $m[1], (int) ($m[2] ?? 0));
        }
        // Garantie de soumission : montant en chiffres (souvent entre parenthèses après les lettres, sur la ligne suivante) ou pourcentage.
        if (preg_match('/(?:garantie|caution)\s+de\s+soumission.{0,260}?\(?\s*(\d{1,3}(?:[ .\x{202F}]\d{3})+|\d{4,})\s*\)?\s*(?:f\s*\.?\s*cfa|fcfa|francs)/isu', $t, $m)) {
            $d['caution'] = number_format((int) preg_replace('/\D/', '', $m[1]), 0, ',', ' ') . ' F CFA';
        } elseif (preg_match('/(?:garantie|caution)\s+de\s+soumission.{0,160}?(\d+(?:[.,]\d+)?\s*%)/isu', $t, $m)) {
            $d['caution'] = str_replace(' ', '', $m[1]) . ' du montant de l\'offre';
        }
        if (preg_match('/autorit[ée]\s+contractante\s*:?\s*([^\n]{4,150})/iu', $t, $m)) {
            $d['autorite'] = trim($m[1], " .:;");
        } elseif (preg_match('/(?:prmp|personne\s+responsable\s+des\s+march[ée]s\s+publics)\s*(?:\(prmp\))?\s+(?:de\s+la|du|de\s+l\'|des|de)\s+([^\n,]{4,120})/iu', $t, $m)) {
            $d['autorite'] = trim($m[1], " .:;");
        }
        if (!empty($d['autorite'])) {
            // L'autorité s'arrête au premier verbe de la phrase (« … lance une demande de cotation »).
            $d['autorite'] = trim(preg_split('/\s+(?:lance|sollicite|invite|informe|porte|envisage|a\s+l\'honneur|met|recrute)\b/iu', $d['autorite'])[0], " .:;,");
            $d['autorite'] = preg_replace('/^(?:la|le|les|l[\'’])\s*/iu', '', $d['autorite']);
            $d['autorite'] = trim(preg_split('/\s+(?:e-?mail|t[ée]l[ée]?phone|t[ée]l\b|bp\b|b\.p\.|adresse|site\s+web|contact)\b/iu', $d['autorite'])[0], " .:;,-");
            if (mb_strlen($d['autorite']) < 3 || !preg_match('/^\p{Lu}/u', $d['autorite'])) {
                $d['autorite'] = null; // fragment de phrase (« peut, soit contacter… ») plutôt qu'un nom
            }
        }
        // Financement : « Source de financement : … », « financé par / sur … », « a obtenu de [bailleur] des fonds », « budget … gestion 2026 ».
        $fin = null;
        if (preg_match('/source\s+de\s+financement\s*:?\s*([^\n]{4,150})/iu', $t, $m)
            || preg_match('/financ[ée]e?s?\s+(?:par|sur)\s+([^\n.(]{4,150})/iu', $t, $m)
            || preg_match('/(?:a\s+obtenu|a\s+sollicit[ée]\s+et\s+obtenu)\s+(?:de\s+(?:la|l\'|du|des)\s+)?(.{4,120}?)\s+(?:des\s+fonds|un\s+(?:pr[êe]t|don|cr[ée]dit))/isu', $t, $m)) {
            $fin = trim(preg_replace('/\s+/u', ' ', $m[1]), " .:;,");
        } elseif (preg_match('/budget\s+(?:de\s+l\'[ée]tat|national|communal|autonome|g[ée]n[ée]ral)?[^\n.]{0,40}?(?:gestion|exercice)\s+(20\d\d)/iu', $t, $m)) {
            $fin = trim(preg_replace('/\s+/u', ' ', $m[0]));
        }
        if ($fin) {
            $d['financement'] = mb_substr($fin, 0, 150);
            $fn = self::norm($fin);
            $d['financement_type'] = preg_match('/banque|\bbad\b|union europeenne|\bafd\b|\bbid\b|boad|nations unies|unicef|fida|\bida\b|partenaire|islamic|kfw|giz|enabel|usaid|jica|pnud|fonds africain/', $fn) ? 'exterieur'
                : (preg_match('/budget|national|communal|etat|fonds propres|tresor/', $fn) ? 'national' : null);
        }
        $d['reserve_mpme'] = (bool) preg_match('/\bmpme\b|petites et moyennes entreprises/', $n);

        $cles = ['titre', 'reference', 'date_limite', 'autorite', 'procedure'];
        $confiance = (int) round(100 * count(array_filter(array_intersect_key($d, array_flip($cles)))) / count($cles));
        return [array_filter($d, fn ($v) => $v !== null && $v !== ''), $confiance];
    }

    /** @return array{0: array, 1: int} */
    public function avecIa(string $texte, ?string $url = null): array
    {
        $enum = fn (array $ref) => ['type' => ['string', 'null'], 'enum' => array_merge(array_keys($ref), [null])];
        $schema = [
            'type' => 'object',
            'properties' => [
                'est_avis' => ['type' => 'boolean', 'description' => 'Vrai si le texte est bien un avis d\'appel à concurrence (marché public) encore à venir ou en cours.'],
                'titre' => ['type' => ['string', 'null'], 'description' => 'Objet du marché, tel que publié.'],
                'reference' => ['type' => ['string', 'null']],
                'autorite' => ['type' => ['string', 'null'], 'description' => 'Autorité contractante (ministère, commune, société d\'État…).'],
                'procedure' => $enum(MarchesPublics::PROCEDURES) + ['description' => 'Procédure de passation : ' . self::liste(MarchesPublics::PROCEDURES)],
                'nature' => $enum(MarchesPublics::NATURES) + ['description' => 'Nature du marché : ' . self::liste(MarchesPublics::NATURES)],
                'portee' => $enum(MarchesPublics::PORTEES),
                'financement' => ['type' => ['string', 'null'], 'description' => 'Source de financement telle que publiée.'],
                'financement_type' => $enum(MarchesPublics::FINANCEMENTS),
                'date_limite' => ['type' => ['string', 'null'], 'description' => 'Date limite de dépôt, format AAAA-MM-JJ.'],
                'heure_limite' => ['type' => ['string', 'null'], 'description' => 'Heure limite de dépôt, format HH:MM.'],
                'date_ouverture' => ['type' => ['string', 'null'], 'description' => 'Date d\'ouverture des plis, AAAA-MM-JJ.'],
                'heure_ouverture' => ['type' => ['string', 'null'], 'description' => 'HH:MM.'],
                'lieu_depot' => ['type' => ['string', 'null']],
                'lieu_consultation' => ['type' => ['string', 'null'], 'description' => 'Où consulter et retirer le dossier, et à quelles conditions.'],
                'caution' => ['type' => ['string', 'null'], 'description' => 'Garantie de soumission (montant ou pourcentage).'],
                'montant_estime' => ['type' => ['integer', 'null'], 'description' => 'Montant estimé en francs CFA, seulement s\'il est publié.'],
                'prix_dossier' => ['type' => ['integer', 'null'], 'description' => 'Prix d\'acquisition du dossier en francs CFA.'],
                'nb_lots' => ['type' => ['integer', 'null']],
                'lots' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Intitulé de chaque lot.'],
                'validite_offres' => ['type' => ['integer', 'null'], 'description' => 'Durée de validité des offres, en jours.'],
                'reserve_mpme' => ['type' => 'boolean', 'description' => 'Mesures ou marge de préférence en faveur des MPME mentionnées.'],
                'zone' => ['type' => ['string', 'null'], 'description' => 'Département du Bénin où s\'exécute le marché, si identifiable.'],
            ],
            'required' => ['est_avis', 'titre', 'procedure', 'nature', 'date_limite', 'lots', 'reserve_mpme'],
        ];
        $system = "Tu es un spécialiste des marchés publics du Bénin (loi n° 2020-26 portant code des marchés publics et ses décrets). "
            . "On te donne le texte d'un avis publié en ligne. Remplis le formulaire avec les seules informations présentes dans le texte : "
            . "n'invente rien, mets null quand une information est absente. Dates au format AAAA-MM-JJ, heures HH:MM, montants en francs CFA entiers.";
        $user = ($url ? "Adresse de l'avis : {$url}\n\n" : '') . "Texte de l'avis :\n\n" . mb_substr($texte, 0, 24000);
        $d = $this->claude->tool('collecte', $system, $user, 'avis_marche', 'Champs structurés d\'un avis d\'appel à concurrence.', $schema);

        if (empty($d['est_avis'])) {
            return [['est_avis' => false], 0];
        }
        $d['lots'] = implode("\n", array_filter((array) ($d['lots'] ?? [])));
        $d = array_filter($d, fn ($v) => $v !== null && $v !== '' && $v !== []);
        $cles = ['titre', 'reference', 'date_limite', 'autorite', 'procedure'];
        return [$d, (int) round(100 * count(array_intersect_key($d, array_flip($cles))) / count($cles))];
    }

    // ── Aides ──
    public static function norm(string $s): string
    {
        return ' ' . mb_strtolower(Str::ascii(str_replace(['’', '‘'], "'", $s))) . ' ';
    }

    private static function premier(string $n, array $carte): ?string
    {
        foreach ($carte as $motif => $cle) {
            if (str_contains($n, $motif)) {
                return $cle;
            }
        }
        return null;
    }

    private static function liste(array $ref): string
    {
        return implode(' ; ', array_map(fn ($k, $v) => "{$k} = {$v}", array_keys($ref), $ref));
    }

    /** Première date trouvée après une expression (jj/mm/aaaa ou « 12 décembre 2026 »), au format AAAA-MM-JJ. */
    private static function dateApres(string $t, string $avant): ?string
    {
        // La date la plus proche de l'expression (« au plus tard le … »), écrite 10/12/2026, 10 décembre 2026 ou 2026-12-10.
        $mois = 'janvier|fevrier|février|mars|avril|mai|juin|juillet|aout|août|septembre|octobre|novembre|decembre|décembre';
        if (!preg_match('/' . $avant . '/iu', $t, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $zone = substr($t, $m[0][1], 260);
        $num = ['janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7, 'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'decembre' => 12];
        $trouvees = [];
        if (preg_match('/(\d{1,2})\s*[\/.\-]\s*(\d{1,2})\s*[\/.\-]\s*(\d{4})/u', $zone, $x, PREG_OFFSET_CAPTURE)) {
            $trouvees[$x[0][1]] = [(int) $x[3][0], (int) $x[2][0], (int) $x[1][0]];
        }
        if (preg_match('/(\d{1,2})(?:er)?\s+(' . $mois . ')\s+(\d{4})/iu', $zone, $x, PREG_OFFSET_CAPTURE)) {
            $trouvees[$x[0][1]] = [(int) $x[3][0], $num[Str::ascii(mb_strtolower($x[2][0]))] ?? 0, (int) $x[1][0]];
        }
        if (preg_match('/(20\d\d)-(\d{2})-(\d{2})/u', $zone, $x, PREG_OFFSET_CAPTURE)) {
            $trouvees[$x[0][1]] = [(int) $x[1][0], (int) $x[2][0], (int) $x[3][0]];
        }
        if (!$trouvees) {
            return null;
        }
        ksort($trouvees);
        [$a, $mo, $j] = reset($trouvees);
        return checkdate($mo, $j, $a) ? sprintf('%04d-%02d-%02d', $a, $mo, $j) : null;
    }

    /**
     * Référence de l'avis, par ordre de fiabilité : format SIGMaP du portail national (F_DI_127414, espaces d'OCR tolérés),
     * « Référence … : », « Avis n° : », puis « N° … ». Les numéros de lois, décrets et arrêtés cités sont ignorés.
     */
    private static function reference(string $t): ?string
    {
        if (preg_match('/\b((?:T|F|S|PI)\s?_\s?[A-Za-z0-9-]{2,30}(?:\s?_\s?[A-Za-z0-9-]{1,30})*\s?_\s?\d{5,8})\b/u', $t, $m)) {
            return preg_replace('/\s+/', '', $m[1]);
        }
        $motifs = [
            '/r[ée]f[ée]rence\s*(?:de\s+l.(?:avis|appel)[^:\n]{0,20}|de\s+la\s+(?:drp|dc|dp)|du\s+dao)?\s*(?:n\s*[°º])?\s*:?\s*([A-Z0-9][A-Z0-9\-_\.]*(?:\s*\/\s*[A-Z0-9\-_\.]+)+|[A-Z0-9][A-Z0-9\/\-_\.]{4,60})/iu',
            '/avis\s+(?:d.appel[^:\n]{0,40}?)?n\s*[°º]\s*:?\s*([A-Z0-9][A-Z0-9\-_\.]*(?:\s*\/\s*[A-Z0-9\-_\.]+)+|[A-Z0-9][A-Z0-9\/\-_\.]{4,60})/iu',
            '/(?:\bn\s*[°º]|\bno\.|\bnum[ée]ro)\s*:?\s*([A-Z0-9][A-Z0-9\/\-_\.]{4,60})/iu',
        ];
        foreach ($motifs as $re) {
            if (!preg_match_all($re, $t, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach ($all as $m) {
                $avant = mb_strtolower(substr($t, max(0, $m[0][1] - 25), min(25, $m[0][1])));
                $ref = trim(preg_replace('/\s+(?:du|en\s+date|portant|relatif).*$/iu', '', $m[1][0]), " .-/");
                $ref = preg_replace('/\s*\/\s*/', '/', $ref);
                if (preg_match('/\b(?:loi|d[ée]cret|arr[êe]t[ée]|ordonnance|directive|certificat)\b/u', $avant) || ctype_digit(str_replace(' ', '', $ref)) || !preg_match('/\d/', $ref)) {
                    continue; // texte réglementaire cité, numéro interne d'un site, ou mot sans chiffre
                }
                return mb_substr($ref, 0, 60);
            }
        }
        return null;
    }
}
