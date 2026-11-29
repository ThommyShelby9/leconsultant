<?php

namespace App\Services\Collecte;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Collecte des avis sur les sources configurées (3 fois par jour). Chaque avis trouvé est proposé à l'équipe :
 * rien n'est publié sans approbation humaine (Administration › Offres collectées).
 */
class Collecteur
{
    private const AGENT = 'LeConsultantBot/1.0 (+https://leconsultant.bj ; veille des marches publics)';
    /** Publications qui ne sont pas des avis ouverts à la concurrence (résultats, PV, attributions, suspensions, plans). */
    private const EXCLUSIONS = '/^\s*(?:[a-z]{2,10}\s*:\s*)?(?:r[ée]sultats?|pv\b|proc[èe]s[- ]verbal|avis\s+d.attribution|attribution|note\s+de\s+(?:suspension|lev[ée]e)|lev[ée]e\s+de\s+suspension|liste\s+(?:restreinte|des\s+(?:candidats|soumissionnaires))|plan\s+(?:de\s+)?passation|rapport|avis\s+d.annulation|annulation)/iu';
    private const LIBELLES_GENERIQUES = '/^\s*(?:t[ée]l[ée]charger|lire\s+la\s+suite|voir|en\s+savoir\s+plus|d[ée]tails?|consulter|cliquez|demander|postuler|plus\s+d.infos)/iu';
    private const MOTIFS = '/appel\s*d.offres|avis|cotation|manifestation|demande\s+de\s+propositions|\bDAO\b|\bAAO|\bDRP\b|\bAMI\b|consultation|march[ée]s?\s+publics?/iu';

    public function __construct(private Extracteur $extracteur, private Ocr $ocr, private Doublons $doublons) {}

    /** @return array{trouves: int, nouveaux: int, erreurs: int} */
    public function source(object $src, int $limite = 30): array
    {
        $stats = ['trouves' => 0, 'nouveaux' => 0, 'erreurs' => 0];
        if ($src->type === 'api_mpbj') {
            return $this->portailMarchesPublics($src, $limite);
        }
        try {
            $candidats = match ($src->type) {
                'rss' => $this->depuisRss($src),
                'wp_json' => $this->depuisWordpress($src),
                'pdf' => [['url' => $src->url, 'titre' => null]],
                default => $this->depuisHtml($src),
            };
        } catch (\Throwable $e) {
            DB::table('collecte_sources')->where('id', $src->id)->update(['dernier_passage' => now(), 'derniere_erreur' => mb_substr($e->getMessage(), 0, 1000)]);
            Log::warning('Collecte : source illisible', ['source' => $src->nom, 'erreur' => $e->getMessage()]);
            return ['trouves' => 0, 'nouveaux' => 0, 'erreurs' => 1];
        }

        $candidats = array_filter($candidats, fn ($c) => !$c['titre'] || !preg_match(self::EXCLUSIONS, html_entity_decode($c['titre'], ENT_QUOTES | ENT_HTML5)));
        foreach (array_slice($candidats, 0, $limite) as $c) {
            $stats['trouves']++;
            $empreinteUrl = hash('sha256', 'url|' . self::normUrl($c['url']));
            if (DB::table('offres_proposees')->where('empreinte', $empreinteUrl)->exists()) {
                continue; // déjà vu lors d'une collecte précédente
            }
            try {
                if ($this->traiter($src, $c, $empreinteUrl)) {
                    $stats['nouveaux']++;
                }
            } catch (\Throwable $e) {
                if (preg_match('/^HTTP (404|410) /', $e->getMessage())) {
                    $this->marquer($empreinteUrl, $src, $c, 'Lien mort sur le site source'); // fichier retiré : plus retenté
                    continue;
                }
                $stats['erreurs']++;
                Log::warning('Collecte : avis non traité', ['source' => $src->nom, 'url' => $c['url'], 'erreur' => $e->getMessage()]);
            }
        }
        DB::table('collecte_sources')->where('id', $src->id)->update(['dernier_passage' => now(), 'derniers_trouves' => $stats['nouveaux'],
            'derniere_erreur' => $stats['erreurs'] ? "{$stats['erreurs']} avis non traités (voir le journal)" : null]);
        return $stats;
    }

    private function traiter(object $src, array $c, string $empreinteUrl): bool
    {
        [$texte, $fichier] = isset($c['html']) ? $this->lireHtml($c['html'], $c['url']) : $this->lire($c['url']);
        if (mb_strlen(trim($texte)) < 80) {
            return false;
        }
        [$donnees, $confiance] = $this->extracteur->sansIa($texte, $c['titre']);
        $methode = 'parseur';
        // Claude en dernier recours : source « Avec IA », ou source mixte dont l'OCR et le parseur n'ont trouvé ni
        // le titre ni la date limite. Plafond mensuel dans ClaudeClient.
        $essentielManquant = empty($donnees['titre']) || empty($donnees['date_limite']);
        if (($src->methode === 'ia' || ($src->methode === 'mixte' && $essentielManquant)) && app(\App\Services\Ia\ClaudeClient::class)->disponible()) {
            [$donneesIa, $confianceIa] = $this->extracteur->avecIa($texte, $c['url']);
            if (($donneesIa['est_avis'] ?? true) === false) {
                $this->marquer($empreinteUrl, $src, $c, 'Pas un avis de marché (IA)');
                return false;
            }
            $donnees = array_merge($donnees, $donneesIa);
            $confiance = max($confiance, $confianceIa);
            $methode = 'ia';
        }
        if (empty($donnees['titre']) && preg_match('/\.pdf$/i', $chemin = rawurldecode((string) parse_url($c['url'], PHP_URL_PATH)))) {
            $donnees['titre'] = self::titreFichier($chemin); // « Avis___DRP_N°_481____Acquisition_d'appareils….PDF »
        }
        if (empty($donnees['titre'])) {
            $this->marquer($empreinteUrl, $src, $c, 'Titre introuvable');
            return false;
        }
        if (!empty($donnees['date_limite']) && $donnees['date_limite'] < now()->toDateString()) {
            $this->marquer($empreinteUrl, $src, $c, 'Avis clos (date limite ' . $donnees['date_limite'] . ')');
            return false;
        }
        return $this->proposer($src->id, $c['url'], $empreinteUrl, $donnees, $texte, $fichier, $methode, $confiance);
    }

    /**
     * Enregistre une proposition après le contrôle des doublons (offres en ligne et propositions en cours) :
     * doublon certain → classé « Doublons » ; doublon probable → reste à approuver, avec l'avertissement.
     * Sert aussi à l'outil « journal papier ». @return bool true si une nouvelle proposition est à approuver
     */
    public function proposer(?int $sourceId, ?string $url, string $empreinte, array $d, ?string $texte, ?string $fichier, string $methode, int $confiance): bool
    {
        $dbl = $this->doublons->verifier($d);
        // Un addendum / rectificatif ressemble à l'avis d'origine : ce n'est pas un doublon, c'est une mise à jour à appliquer.
        $modificatif = !empty($d['modificatif']);
        $certain = $dbl && $dbl['niveau'] === 'certain' && !$modificatif;
        $motif = $dbl ? ($modificatif ? 'Addendum / rectificatif de ' . ($dbl['offre_id'] ? 'l\'offre en ligne' : 'la proposition') . ' (' . $dbl['motif'] . ')'
            : ($certain ? 'Doublon : ' : 'Doublon probable : ') . $dbl['motif']) : ($modificatif ? 'Addendum / rectificatif : avis d\'origine introuvable' : null);
        DB::table('offres_proposees')->insert([
            'source_id' => $sourceId, 'url' => $url ? mb_substr($url, 0, 500) : null, 'empreinte' => $empreinte,
            'titre' => mb_substr($d['titre'], 0, 500), 'donnees' => json_encode($d, JSON_UNESCAPED_UNICODE),
            'texte' => $texte !== null && $texte !== '' ? mb_substr($texte, 0, 60000) : null, 'fichier' => $fichier, 'methode' => $methode,
            'confiance' => $confiance, 'statut' => $certain ? 'doublon' : 'en_attente',
            'doublon_offre_id' => $dbl['offre_id'] ?? null, 'doublon_proposee_id' => $dbl['proposee_id'] ?? null,
            'doublon_score' => $dbl['score'] ?? null, 'doublon_motif' => $motif,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return !$certain;
    }

    /** Trace d'un lien écarté, pour ne pas le relire à chaque collecte. */
    private function marquer(string $empreinte, object $src, array $c, string $motif): void
    {
        DB::table('offres_proposees')->insertOrIgnore(['source_id' => $src->id, 'url' => mb_substr($c['url'], 0, 500), 'empreinte' => $empreinte,
            'titre' => mb_substr($c['titre'] ?: $c['url'], 0, 500), 'donnees' => '{}', 'methode' => 'parseur', 'statut' => 'rejetee',
            'motif_rejet' => $motif, 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Portail des marchés publics du Bénin (www.marches-publics.bj) : API publique du portail (portail/appelsoffres),
     * avis déjà structurés (objet, référence, autorité, type, dates, lots, PDF). Le PDF de l'avis est téléchargé
     * (dossier de l'offre) et lu pour la procédure, la caution et le financement ; l'IA ne sert qu'en complément.
     */
    private function portailMarchesPublics(object $src, int $limite): array
    {
        $stats = ['trouves' => 0, 'nouveaux' => 0, 'erreurs' => 0];
        $base = rtrim($src->url ?: 'https://api.marches-publics.bj/v2/api/', '/') . '/';
        $natures = ['T' => 'travaux', 'F' => 'fournitures', 'S' => 'services', 'PI' => 'pi_cabinet'];
        try {
            for ($page = 0; $page < 20 && $stats['nouveaux'] < $limite; $page++) {
                $data = $this->get($base . 'portail/appelsoffres?page=' . $page . '&size=50')->json();
                $items = (array) ($data['content'] ?? []);
                $nouveauxPage = 0;
                foreach ($items as $it) {
                    if ($stats['nouveaux'] + $nouveauxPage >= $limite) {
                        break;
                    }
                    $stats['trouves']++;
                    if (!empty($it['expired'])) {
                        continue;
                    }
                    $empreinte = hash('sha256', 'mpbj|' . ($it['dosID'] ?? ''));
                    if (empty($it['dosID']) || DB::table('offres_proposees')->where('empreinte', $empreinte)->exists()) {
                        continue;
                    }
                    try {
                        $nouveauxPage += $this->avisPortail($src, $it, $empreinte, $natures) ? 1 : 0;
                    } catch (\Throwable $e) {
                        $stats['erreurs']++;
                        Log::warning('Collecte portail : avis non traité', ['dosID' => $it['dosID'], 'erreur' => $e->getMessage()]);
                    }
                }
                $stats['nouveaux'] += $nouveauxPage;
                if (!empty($data['last']) || !$items || $nouveauxPage === 0 && $page > 0) {
                    break; // dernière page, ou page entièrement déjà connue
                }
            }
        } catch (\Throwable $e) {
            $stats['erreurs']++;
            DB::table('collecte_sources')->where('id', $src->id)->update(['dernier_passage' => now(), 'derniere_erreur' => mb_substr($e->getMessage(), 0, 1000)]);
            return $stats;
        }
        DB::table('collecte_sources')->where('id', $src->id)->update(['dernier_passage' => now(), 'derniers_trouves' => $stats['nouveaux'],
            'derniere_erreur' => $stats['erreurs'] ? "{$stats['erreurs']} avis non traités (voir le journal)" : null]);
        return $stats;
    }

    private function avisPortail(object $src, array $it, string $empreinte, array $natures): bool
    {
        $ao = (array) ($it['appelsoffres'] ?? []);
        $ac = (array) ($it['autoriteContractante'] ?? []);
        $hm = fn ($h) => $h ? substr((string) $h, 0, 5) : null;
        $d = array_filter([
            'titre' => trim((string) ($ao['apoObjet'] ?? '')),
            'reference' => $it['dosReference'] ?? ($ao['apoReference'] ?? null),
            'autorite' => trim((string) ($ac['denomination'] ?? '')) ?: null,
            'autorite_portail_id' => $ac['id'] ?? null, 'autorite_sigle' => $ac['sigle'] ?? null,
            'nature' => $natures[$ao['typemarche']['code'] ?? ''] ?? null,
            'date_limite' => $it['dosDateLimiteDepot'] ?? null,
            'heure_limite' => $hm($it['dosHeurelimitedepot'] ?? null),
            'date_ouverture' => $it['dosDateOuvertueDesplis'] ?? null,
            'heure_ouverture' => $hm($it['dosHeureOuvertureDesPlis'] ?? null),
            'lieu_consultation' => $it['doslieuacquisitiondao'] ?? null,
            'lieu_depot' => $it['dosLieuDepotDossier'] ?? ($it['doslieuacquisitiondao'] ?? null),
            'nb_lots' => !empty($it['dosNombreLots']) ? (int) $it['dosNombreLots'] : null,
        ], fn ($v) => $v !== null && $v !== '');
        if (empty($d['titre'])) {
            return false;
        }
        // Avis en PDF : gardé pour le dossier de l'offre et lu pour la procédure, la caution, le financement.
        $texte = '';
        $fichier = null;
        if (!empty($it['dosFichier'])) {
            try {
                [$texte, $fichier] = $this->lire(str_replace(' ', '%20', $it['dosFichier']));
            } catch (\Throwable $e) {
                Log::info('Collecte portail : PDF illisible', ['dosID' => $it['dosID'], 'erreur' => $e->getMessage()]);
            }
        }
        $methode = 'parseur';
        if ($texte !== '') {
            [$lu] = $this->extracteur->sansIa($texte, $d['titre']);
            $d += array_intersect_key($lu, array_flip(['procedure', 'portee', 'caution', 'financement', 'financement_type', 'reserve_mpme']));
            // Le portail fournit déjà les champs essentiels : Claude seulement si la source est réglée « Avec IA ».
            if (empty($d['procedure']) && $src->methode === 'ia' && app(\App\Services\Ia\ClaudeClient::class)->disponible()) {
                [$ia] = $this->extracteur->avecIa($texte, $it['dosFichier'] ?? null);
                $d += array_diff_key($ia, array_flip(['titre', 'reference', 'autorite', 'nature', 'date_limite', 'est_avis']));
                $methode = 'ia';
            }
        }
        return $this->proposer($src->id, (string) ($it['dosFichier'] ?? 'https://www.marches-publics.bj/appels-doffres'), $empreinte, $d,
            $texte, $fichier, $methode, empty($d['procedure']) ? 85 : 95);
    }

    /** @return array<int, array{url: string, titre: ?string}> */
    private function depuisHtml(object $src): array
    {
        $html = $this->get($src->url)->body();
        $crawler = new Crawler($html, $src->url);
        $liens = $src->selecteur ? $crawler->filter($src->selecteur) : $crawler->filter('a[href]');
        $out = [];
        $liens->each(function (Crawler $a) use (&$out, $src) {
            $node = $a->nodeName() === 'a' ? $a : ($a->filter('a[href]')->count() ? $a->filter('a[href]')->first() : null);
            if (!$node) {
                return;
            }
            $url = rescue(fn () => $node->link()->getUri(), null, false);
            $titre = trim(preg_replace('/\s+/u', ' ', $node->text('')));
            if (!$url || !str_starts_with($url, 'http')) {
                return;
            }
            if ($src->motif_lien && !str_contains($url, $src->motif_lien)) {
                return;
            }
            if (!$src->selecteur && !preg_match(self::MOTIFS, $titre . ' ' . $url)) {
                return;
            }
            // Plusieurs liens vers le même avis (image, titre, « Voir ») : le libellé le plus parlant est gardé.
            $titre = mb_strlen($titre) >= 15 && !preg_match(self::LIBELLES_GENERIQUES, $titre) ? $titre : null;
            $cle = self::normUrl($url);
            if (!isset($out[$cle]) || mb_strlen((string) $titre) > mb_strlen((string) $out[$cle]['titre'])) {
                $out[$cle] = ['url' => $url, 'titre' => $titre];
            }
        });
        return array_values($out);
    }

    /**
     * Site WordPress exposant ses avis par l'interface publique wp-json (ex. BOAD : admin.boad.org/wp-json/wp/v2/tender).
     * Le contenu de l'avis est dans la réponse : pas de seconde requête, sauf pour le PDF joint.
     */
    private function depuisWordpress(object $src): array
    {
        $url = $src->url . (str_contains($src->url, '?') ? '&' : '?') . 'per_page=30&orderby=date&order=desc';
        $out = [];
        foreach ((array) $this->get($url)->json() as $p) {
            $html = (string) ($p['acf']['presentation']['text'] ?? '') . (string) ($p['content']['rendered'] ?? '') ?: (string) ($p['excerpt']['rendered'] ?? '');
            if (!empty($p['link'])) {
                $out[] = ['url' => $p['link'], 'titre' => trim(html_entity_decode(strip_tags((string) ($p['title']['rendered'] ?? '')), ENT_QUOTES | ENT_HTML5)) ?: null,
                    'html' => '<html><body><article>' . $html . '</article></body></html>'];
            }
        }
        return $out;
    }

    private function depuisRss(object $src): array
    {
        $xml = @simplexml_load_string($this->get($src->url)->body());
        if (!$xml) {
            throw new \RuntimeException('Flux RSS illisible.');
        }
        $out = [];
        foreach ($xml->xpath('//item|//*[local-name()="entry"]') ?: [] as $it) {
            $url = (string) ($it->link['href'] ?? $it->link);
            if ($url) {
                $out[] = ['url' => $url, 'titre' => trim((string) $it->title) ?: null];
            }
        }
        return $out;
    }

    /** Texte de l'avis (page HTML ou PDF) ; un PDF est gardé en stockage privé pour le dossier de l'offre. @return array{0: string, 1: ?string} */
    private function lire(string $url): array
    {
        $r = $this->get($url);
        $type = strtolower((string) $r->header('Content-Type'));
        if (str_contains($type, 'pdf') || str_ends_with(strtolower(parse_url($url, PHP_URL_PATH) ?? ''), '.pdf')) {
            $chemin = 'collecte/' . Str::uuid() . '.pdf';
            Storage::disk('local')->put($chemin, $r->body());
            return [$this->ocr->pdf(Storage::disk('local')->path($chemin))['texte'], $chemin];
        }
        return $this->lireHtml($r->body(), $url);
    }

    /** Texte de la zone principale d'une page ; si l'avis y est surtout un PDF joint (page courte), le PDF est lu aussi et conservé. */
    private function lireHtml(string $html, string $url): array
    {
        $crawler = new Crawler($html, $url);
        $crawler->filter('script, style, nav, header, footer, noscript')->each(fn (Crawler $n) => $n->getNode(0)?->parentNode?->removeChild($n->getNode(0)));
        $sel = 'article, main, .entry-content, .content, #content';
        $zone = $crawler->filter($sel)->count() ? $crawler->filter($sel)->first() : $crawler->filter('body');
        $texte = trim(preg_replace("/[ \t]+/u", ' ', preg_replace("/\n{3,}/", "\n\n", $zone->count() ? $zone->text('', false) : '')));
        $fichier = null;
        if (mb_strlen($texte) < 1500 && $zone->count()) {
            $estPdf = fn (Crawler $a) => (bool) preg_match('/\.pdf($|\?)|system\/files|uploads\/.+\.pdf/i', (string) $a->attr('href'));
            $pdf = $zone->filter('a[href]')->reduce($estPdf)->first();
            if (!$pdf->count()) {
                $pdf = $crawler->filter('a[href]')->reduce($estPdf)->first(); // pièce jointe hors de la zone principale (ex. Drupal)
            }
            $lien = $pdf->count() ? rescue(fn () => $pdf->link()->getUri(), null, false) : null;
            // Visionneuse intégrée (pdf.js, iframe, embed) : l'adresse du PDF est dans data-src, src ou le paramètre file=.
            $vue = $crawler->filter('iframe[data-src], iframe[src], embed[src], object[data]')->reduce(fn (Crawler $n) => (bool) preg_match('/\.pdf|file=/i', (string) ($n->attr('data-src') ?: $n->attr('src') ?: $n->attr('data'))))->first();
            if (!$lien && $vue->count()) {
                $src = (string) ($vue->attr('data-src') ?: $vue->attr('src') ?: $vue->attr('data'));
                parse_str((string) parse_url($src, PHP_URL_QUERY), $q);
                $lien = (string) \GuzzleHttp\Psr7\UriResolver::resolve(new \GuzzleHttp\Psr7\Uri($url), new \GuzzleHttp\Psr7\Uri(!empty($q['file']) && !str_contains($src, '.pdf?') && !$vue->attr('data-src') ? $q['file'] : $src));
            }
            if ($lien) {
                [$texPdf, $fichier] = rescue(fn () => $this->lire(str_replace(' ', '%20', $lien)), ['', null], false);
                $texte = trim($texte . "\n\n" . $texPdf);
            }
        }
        return [$texte, $fichier];
    }

    private function get(string $url): \Illuminate\Http\Client\Response
    {
        $r = Http::withHeaders(['User-Agent' => self::AGENT, 'Accept-Language' => 'fr'])->timeout(40)->retry(2, 3000, throw: false)->get($url);
        if (!$r->successful()) {
            throw new \RuntimeException("HTTP {$r->status()} sur {$url}");
        }
        return $r;
    }

    private static function titreFichier(string $chemin): ?string
    {
        $t = preg_replace('/\.pdf$/i', '', basename($chemin));
        $t = trim(preg_replace('/[_\s]+/u', ' ', $t));
        $t = preg_replace('/^(?:avis\s+)?(?:(?:dao|drp|ami|aao|dc|dp|demande\s+de\s+cotation)\s+)?(?:n\s*°?\s*\d+\s*)?/iu', '', $t);
        $t = preg_replace('/\s+\d{6,8}$/', '', trim($t, ' -'));
        return mb_strlen($t) >= 12 ? mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1) : null;
    }

    private static function normUrl(string $u): string
    {
        $u = preg_replace('/#.*$/', '', trim($u));
        return rtrim(preg_replace('/([?&])(utm_[^&]+|fbclid=[^&]+)&?/', '$1', $u), '?&/');
    }
}
