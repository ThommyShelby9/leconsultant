<?php

namespace App\Services\Prospection;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Recherche du contact professionnel d'une entreprise, sans IA (décision du client, 02/12/2026) :
 *  1. l'API Brave Search trouve le site officiel de l'entreprise (« raison sociale » + Bénin) ;
 *  2. la page d'accueil et la page de contact du site sont lues, et les adresses qui y sont publiées en sont extraites
 *     (liens mailto et adresses visibles) ; robots.txt est respecté.
 * Une adresse n'est jamais devinée : elle doit figurer sur le site de l'entreprise, ou dans un résultat de recherche
 * qui porte le nom de l'entreprise (confiance moyenne, à valider).
 */
class Enrichissement
{
    private const AGENT = 'LeConsultantBot/1.0 (+https://leconsultant.bj ; contact professionnel des titulaires de marchés publics)';
    private const API = 'https://api.search.brave.com/res/v1/web/search';

    /** Sites qui ne sont pas celui de l'entreprise : réseaux sociaux, annuaires génériques, administrations, presse. */
    private const DOMAINES_EXCLUS = '/(^|\.)(facebook|fb|linkedin|twitter|x|instagram|youtube|tiktok|wikipedia|wikimedia|google|bing|yahoo|pinterest|marches-publics|gouv|armp|finances|presidence|assemblee-nationale|24haubenin|lanouvelletribune|beninwebtv|banouto|fraternitebj|lematinal|acotonou|africaintelligence|jeuneafrique|kompass|goafricaonline|cylex|infobel|dnb|opencorporates|charika|annuaire|pagesjaunes|yelp|tripadvisor|leconsultant)\.[a-z.]+$/i';
    private const DOMAINES_EMAIL_EXCLUS = '/(\.gouv\.bj|marches-publics\.bj|armp\.bj|example\.|exemple\.|domain\.|sentry|wixpress|wix\.com|godaddy|cloudflare|googleapis|w3\.org|schema\.org)$/i';
    private const GENERIQUES = ['contact', 'info', 'infos', 'commercial', 'direction', 'secretariat', 'sales', 'admin', 'office', 'accueil', 'service', 'hello', 'bonjour', 'devis'];

    public function cle(): string
    {
        return (string) config('prospection.brave_key');
    }

    /** Clé présente et plafond mensuel de recherches non atteint. */
    public function disponible(): bool
    {
        return $this->cle() !== '' && DB::table('prospects')->where('enrichi_le', '>=', now()->startOfMonth())->count() < (int) config('prospection.recherches_mois');
    }

    /** Recherche le contact d'un prospect et l'enregistre. Retourne le nouvel état d'enrichissement. */
    public function enrichir(object $p): string
    {
        try {
            $r = $this->chercher($p);
        } catch (\Throwable $e) {
            Log::warning('Prospection : recherche du contact en échec', ['prospect' => $p->id, 'erreur' => $e->getMessage()]);
            DB::table('prospects')->where('id', $p->id)->update(['enrichissement' => 'erreur', 'enrichi_le' => now(), 'note' => mb_substr($e->getMessage(), 0, 500), 'updated_at' => now()]);
            return 'erreur';
        }
        $email = $r['email'] ?? null;
        if ($email && DB::table('prospects')->where('email', $email)->where('id', '!=', $p->id)->exists()) {
            $email = null; // adresse déjà prise par une autre entreprise (cabinet, annuaire) : écartée
            $r['note'] = 'Adresse trouvée mais déjà associée à une autre entreprise : écartée.';
        }
        $auto = $email && config('prospection.validation') === 'auto' && ($r['confiance'] ?? '') === 'haute';
        DB::table('prospects')->where('id', $p->id)->update([
            'enrichissement' => $email ? 'trouve' : 'introuvable', 'enrichi_le' => now(),
            'email' => $email, 'site_web' => $r['site'] ?? null, 'telephone' => $r['telephone'] ?? null,
            'contact_source' => $email ? ($r['source'] ?? null) : null, 'confiance' => $email ? ($r['confiance'] ?? null) : null,
            'note' => mb_substr((string) ($r['note'] ?? ''), 0, 500) ?: null,
            'statut' => $email ? ($auto ? 'valide' : 'a_valider') : 'nouveau', 'updated_at' => now(),
        ]);
        return $email ? 'trouve' : 'introuvable';
    }

    /** @return array{email?:?string, site?:?string, telephone?:?string, source?:?string, confiance?:?string, note?:string} */
    private function chercher(object $p): array
    {
        $resultats = $this->brave('"' . $p->raison_sociale . '" Bénin');
        $tokens = $this->tokens($p->raison_sociale);
        // 1. Site officiel : premier résultat dont le domaine évoque le nom de l'entreprise.
        $site = null;
        foreach ($resultats as $res) {
            $host = $this->host($res['url'] ?? '');
            if ($host && !preg_match(self::DOMAINES_EXCLUS, $host) && $this->correspond($host, $tokens)) {
                $site = 'https://' . $host;
                break;
            }
        }
        if ($site) {
            [$emails, $tel, $page] = $this->lireSite($site);
            $email = $this->meilleure($emails, $this->host($site));
            if ($email) {
                $memeDomaine = str_ends_with($email, '@' . preg_replace('/^www\./', '', $this->host($site)));
                return ['email' => $email, 'site' => $site, 'telephone' => $tel, 'source' => $page,
                    'confiance' => $memeDomaine ? 'haute' : 'moyenne', 'note' => 'Adresse publiée sur le site de l\'entreprise.'];
            }
        }
        // 2. Adresse affichée dans un résultat de recherche qui porte le nom de l'entreprise (annuaire, page pro).
        foreach ($resultats as $res) {
            $texte = ($res['title'] ?? '') . ' ' . strip_tags((string) ($res['description'] ?? ''));
            if (!$this->contientNom($texte, $tokens)) {
                continue;
            }
            $email = $this->meilleure($this->emails($texte), null);
            if ($email) {
                return ['email' => $email, 'site' => $site, 'source' => $res['url'] ?? null, 'confiance' => 'moyenne',
                    'note' => 'Adresse affichée dans un résultat de recherche au nom de l\'entreprise : à vérifier.'];
            }
        }
        return ['site' => $site, 'note' => $site ? 'Site trouvé, sans adresse e-mail publiée.' : 'Aucun site ni adresse trouvés.'];
    }

    private function brave(string $q): array
    {
        usleep(1100000); // offre gratuite : une requête par seconde
        $r = Http::withHeaders(['Accept' => 'application/json', 'X-Subscription-Token' => $this->cle()])->timeout(20)
            ->get(self::API, ['q' => $q, 'count' => 10, 'search_lang' => 'fr', 'safesearch' => 'moderate']);
        if (!$r->successful()) {
            throw new \RuntimeException('Recherche Brave : HTTP ' . $r->status() . ' ' . mb_substr($r->body(), 0, 200));
        }
        return (array) $r->json('web.results', []);
    }

    /** Lit la page d'accueil puis au plus deux pages de contact du site. @return array{0:string[],1:?string,2:?string} */
    private function lireSite(string $site): array
    {
        if (!$this->autorise($site)) {
            return [[], null, null];
        }
        $emails = [];
        $tel = null;
        $source = null;
        $pages = [$site . '/'];
        for ($i = 0; $i < count($pages) && $i < 3; $i++) {
            $html = $this->get($pages[$i]);
            if ($html === null) {
                continue;
            }
            $trouvees = $this->emails($html);
            if ($trouvees && !$source) {
                $source = $pages[$i];
            }
            $emails = array_merge($emails, $trouvees);
            $tel ??= preg_match('/(?:\+|00)229[\s.\-]?(?:\d[\s.\-]?){8,10}/', strip_tags($html), $m) ? trim($m[0]) : null;
            if ($i === 0 && preg_match_all('/href=["\']([^"\']*(?:contact|nous-joindre|joindre|a-propos|about)[^"\']*)["\']/i', $html, $mm)) {
                foreach (array_slice(array_unique($mm[1]), 0, 2) as $lien) {
                    $url = str_starts_with($lien, 'http') ? $lien : rtrim($site, '/') . '/' . ltrim($lien, '/');
                    if ($this->host($url) === $this->host($site)) {
                        $pages[] = $url;
                    }
                }
            }
        }
        return [array_values(array_unique($emails)), $tel, $source];
    }

    private function get(string $url): ?string
    {
        try {
            $r = Http::withHeaders(['User-Agent' => self::AGENT])->timeout(12)->withOptions(['allow_redirects' => ['max' => 3]])->get($url);
            return $r->successful() ? mb_substr($r->body(), 0, 600000) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** robots.txt : rien n'est lu si le site interdit tout aux robots. */
    private function autorise(string $site): bool
    {
        $robots = $this->get(rtrim($site, '/') . '/robots.txt');
        if (!$robots) {
            return true;
        }
        $bloc = false;
        foreach (preg_split('/\R/', $robots) as $l) {
            $l = trim(preg_replace('/#.*/', '', $l));
            if (preg_match('/^user-agent:\s*(.+)$/i', $l, $m)) {
                $bloc = trim($m[1]) === '*' || stripos($m[1], 'LeConsultantBot') !== false;
            } elseif ($bloc && preg_match('/^disallow:\s*\/\s*$/i', $l)) {
                return false;
            }
        }
        return true;
    }

    /** @return string[] adresses trouvées dans un texte HTML (mailto et texte, y compris « [at] »). */
    private function emails(string $html): array
    {
        $t = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);
        $t = preg_replace('/\s*(\[at\]|\(at\)|\{at\}| at )\s*/i', '@', $t);
        $t = preg_replace('/\s*(\[dot\]|\(dot\)|\{dot\}| dot )\s*/i', '.', $t);
        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $t, $m);
        return array_values(array_unique(array_filter(array_map(fn ($e) => strtolower(rtrim($e, '.')), $m[0]),
            fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) && !preg_match('/\.(png|jpe?g|gif|webp|svg|css|js)$/i', $e)
                && !preg_match(self::DOMAINES_EMAIL_EXCLUS, substr(strrchr($e, '@'), 1)))));
    }

    /** Meilleure adresse : celle du domaine du site d'abord, puis une adresse générique (contact@, info@…). */
    private function meilleure(array $emails, ?string $host): ?string
    {
        if (!$emails) {
            return null;
        }
        $dom = $host ? preg_replace('/^www\./', '', $host) : null;
        usort($emails, function ($a, $b) use ($dom) {
            $score = fn ($e) => ($dom && str_ends_with($e, '@' . $dom) ? 10 : 0) + (in_array(strtok($e, '@'), self::GENERIQUES, true) ? 5 : 0);
            return $score($b) <=> $score($a);
        });
        return mb_substr($emails[0], 0, 190);
    }

    private function host(string $url): ?string
    {
        $h = parse_url($url, PHP_URL_HOST);
        return $h ? strtolower($h) : null;
    }

    /** Mots significatifs du nom (et sigle) de l'entreprise. @return string[] */
    private function tokens(string $raison): array
    {
        $mots = array_values(array_filter(explode(' ', strtolower(Collecte::cle($raison))), fn ($w) => strlen($w) >= 3
            && !in_array($w, ['les', 'des', 'and', 'the', 'benin', 'group', 'groupe', 'services', 'service', 'international', 'afrique', 'africa', 'fils', 'general', 'generale'], true)));
        $sigle = count($mots) >= 2 ? implode('', array_map(fn ($w) => $w[0], $mots)) : null;
        return array_values(array_filter(array_unique(array_merge($mots, [implode('', $mots)], $sigle && strlen($sigle) >= 3 ? [$sigle] : []))));
    }

    private function correspond(string $host, array $tokens): bool
    {
        $h = str_replace(['-', '.'], '', preg_replace('/^www\./', '', $host));
        foreach ($tokens as $t) {
            if (strlen($t) >= 4 && str_contains($h, $t)) {
                return true;
            }
        }
        return false;
    }

    private function contientNom(string $texte, array $tokens): bool
    {
        $t = strtolower(Str::ascii($texte));
        $n = 0;
        foreach ($tokens as $tok) {
            $n += (int) (strlen($tok) >= 4 && str_contains($t, $tok));
        }
        return $n >= 1;
    }
}
