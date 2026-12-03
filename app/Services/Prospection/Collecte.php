<?php

namespace App\Services\Prospection;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Recueille les entreprises des marchés publics publiées sur le portail national (api.marches-publics.bj) :
 * attributions (provisoires et définitives) et titulaires de marchés (registre des bénéficiaires effectifs, dont seul
 * le nom de l'entreprise titulaire est retenu : jamais l'identité des personnes déclarées).
 */
class Collecte
{
    private const AGENT = 'LeConsultantBot/1.0 (+https://leconsultant.bj ; veille des marches publics)';
    private const NATURES = ['T' => 'travaux', 'F' => 'fournitures', 'S' => 'services', 'PI' => 'prestations intellectuelles'];

    /** @return array{entreprises:int, nouvelles:int, marches:int} */
    public function lancer(int $pagesMax = 40): array
    {
        $st = ['entreprises' => 0, 'nouvelles' => 0, 'marches' => 0];
        foreach (['provisoire', 'definitive'] as $type) {
            $this->parcourir("portail/avisattributions?search=&type={$type}", $pagesMax, function (array $it) use (&$st) {
                $this->ajouter($st, (string) ($it['attriRaisonsocial'] ?? ''), 'attribution', (string) ($it['attriRef'] ?? $it['id'] ?? ''),
                    $it['attriObjet'] ?? null, $it['autorite']['denomination'] ?? null, $it['attriDatepub'] ?? $it['attriDate'] ?? null, $it['attrifichier'] ?? null);
            });
        }
        $this->parcourir('portail/beneficial?search=&annee=', $pagesMax, function (array $it) use (&$st) {
            $this->ajouter($st, (string) ($it['assignee'] ?? ''), 'titulaire', (string) ($it['contractRef'] ?? $it['id'] ?? ''),
                null, $it['authority']['denomination'] ?? null, isset($it['createdAt']) ? substr((string) $it['createdAt'], 0, 10) : null, null);
        });
        return $st;
    }

    private function parcourir(string $chemin, int $pagesMax, callable $traiter): void
    {
        $base = rtrim((string) config('prospection.portail'), '/') . '/';
        for ($page = 0; $page < $pagesMax; $page++) {
            try {
                $data = Http::withHeaders(['User-Agent' => self::AGENT])->timeout(40)->retry(2, 3000, throw: false)
                    ->get($base . $chemin . '&page=' . $page . '&size=50')->json();
            } catch (\Throwable $e) {
                Log::warning('Prospection : portail illisible', ['chemin' => $chemin, 'page' => $page, 'erreur' => $e->getMessage()]);
                return;
            }
            $items = (array) ($data['content'] ?? []);
            $nouveaux = 0;
            foreach ($items as $it) {
                $nouveaux += (int) (bool) $traiter((array) $it);
            }
            if (!empty($data['last']) || !$items) {
                return;
            }
            usleep(400000); // politesse envers le portail
        }
    }

    /** Ajoute (ou complète) l'entreprise et son marché ; un groupement est découpé en ses entreprises membres. */
    private function ajouter(array &$st, string $raison, string $source, string $ref, ?string $objet, ?string $autorite, ?string $date, ?string $url): void
    {
        $raison = trim(preg_replace('/\s+/u', ' ', html_entity_decode($raison, ENT_QUOTES | ENT_HTML5)));
        $sansGroupement = preg_replace('/^\s*(groupement|gpt|grpt)\b[^:A-Za-z0-9]*(d.entreprises?|solidaire|conjoint)?\s*[:\-]?\s*/iu', '', $raison);
        if ($sansGroupement !== $raison || str_contains($raison, '/')) {
            foreach (preg_split('/\s*\/\s*/u', $sansGroupement) as $membre) {
                if (mb_strlen(trim($membre)) >= 2) {
                    $this->ajouterUne($st, trim($membre), $source, $ref, $objet, $autorite, $date, $url);
                }
            }
            return;
        }
        $this->ajouterUne($st, $raison, $source, $ref, $objet, $autorite, $date, $url);
    }

    private function ajouterUne(array &$st, string $raison, string $source, string $ref, ?string $objet, ?string $autorite, ?string $date, ?string $url): void
    {
        $raison = self::nettoyer($raison);
        if ($raison === '') {
            return;
        }
        $cle = self::cle($raison);
        if ($cle === '' || mb_strlen($cle) < 3 || $ref === '') {
            return;
        }
        $st['entreprises']++;
        $nature = self::NATURES[strtoupper((string) strtok($ref, '_'))] ?? null;
        $date = $date && preg_match('/^\d{4}-\d{2}-\d{2}/', $date) ? substr($date, 0, 10) : null;
        $p = DB::table('prospects')->where('cle', $cle)->first(['id', 'dernier_marche_le']);
        if (!$p) {
            $id = DB::table('prospects')->insertGetId([
                'raison_sociale' => mb_substr($raison, 0, 255), 'cle' => $cle, 'nature' => $nature, 'token' => Str::random(40),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $st['nouvelles']++;
        } else {
            $id = $p->id;
        }
        $ins = DB::table('prospect_marches')->insertOrIgnore([
            'prospect_id' => $id, 'source' => $source, 'reference' => mb_substr($ref, 0, 100), 'objet' => $objet ? mb_substr(trim($objet), 0, 500) : null,
            'autorite' => $autorite ? mb_substr(trim($autorite), 0, 255) : null, 'date_marche' => $date, 'url' => $url ? mb_substr($url, 0, 500) : null, 'created_at' => now(),
        ]);
        if ($ins) {
            $st['marches']++;
            $plusRecent = $date && (!$p || !$p->dernier_marche_le || $date >= $p->dernier_marche_le);
            DB::table('prospects')->where('id', $id)->update(array_filter([
                'nb_marches' => DB::raw('nb_marches + 1'),
                'nature' => $nature,
                'dernier_objet' => $plusRecent && $objet ? mb_substr(trim($objet), 0, 500) : null,
                'derniere_autorite' => $plusRecent && $autorite ? mb_substr(trim($autorite), 0, 255) : null,
                'dernier_marche_le' => $plusRecent ? $date : null,
                'updated_at' => now(),
            ], fn ($v) => $v !== null));
        }
    }

    /**
     * Nom d'entreprise seul : sans adresse, téléphone, e-mail ni mention « Ilot », « Lot », « BP »… parfois collés au nom
     * sur le portail. Un fragment qui n'est qu'un numéro ou une adresse donne une chaîne vide (ignoré).
     */
    public static function nettoyer(string $raison): string
    {
        $raison = preg_replace('/\(\s*lots?\b[^)]*\)?/iu', ' ', $raison); // « (LOT 7) » : mention du lot, pas du nom
        // Toujours une coupure : téléphone, e-mail, boîte postale, « : », numéro de téléphone.
        $r = preg_split('/\s*(?:\b(?:t[ée]l(?:[ée]phone)?|cel|cell|e-?mail|courriel|b\.?\s?p)\b\.?\s*[:\-]?|[:;]|\S+@\S+|\+?\d{2}[\d .\-]{6,})/iu', $raison, 2)[0];
        // Mot d'adresse : coupure seulement s'il est suivi d'un numéro (« Lot 156 », « Boulevard X, Lot 3 », « rue 12 »).
        if (preg_match('/\s+\b(?:boulevard|bd|rue|avenue|lot|ilot|parcelle|immeuble|carr[ée]|quartier|sis|situ[ée]e?|adresse)\b(?=[^0-9]{0,40}\d)/iu', $r, $m, PREG_OFFSET_CAPTURE)) {
            $r = substr($r, 0, $m[0][1]);
        }
        $r = trim(preg_replace('/\s+/u', ' ', $r), " \t\n\r\0\x0B,.-(");
        return preg_match('/\p{L}{2,}/u', $r) ? $r : '';
    }

    /**
     * Raison sociale normalisée (clé du registre) : majuscules sans accents ; sans forme juridique, articles, « ET »/« & »,
     * mentions entre parenthèses (lot, sigle), lettres isolées, pluriels ; sans espaces. « RAYB & FILS » = « RAYB ET FILS
     * SARL », « L'AFRICAINE DES ASSURANCES SA » = « AFRICAINE DES ASSURANCES S.A ».
     */
    public static function cle(string $raison): string
    {
        $s = Str::upper(Str::ascii($raison));
        $s = preg_replace('/\([^)]*\)?|\bLOTS?\s*N?\D{0,3}\d+\b/', ' ', $s);            // (LOT 2), (ABC), LOT 3
        $s = preg_replace('/[^A-Z0-9 ]+/', ' ', $s);
        // Sigle écrit avec des points (« P.M.A. », « S.A ») : lettres regroupées avant le reste du nettoyage.
        $s = preg_replace_callback('/\b[A-Z](?:\s+[A-Z]\b){1,}/', fn ($m) => str_replace(' ', '', $m[0]), $s);
        $s = preg_replace('/\b(SARLU?|SA|SAS|SASU|SUARL|ARL|ETS|ETABLISSEMENTS?|ENTREPRISES?|STE|SOCIETE|GIE|SCS|SNC|CABINET|GROUPEMENT)\b/', ' ', $s);
        $s = preg_replace('/\b(L|LA|LE|LES|DE|DES|DU|D|ET|AND|THE|AU|AUX|EN|A)\b/', ' ', $s);
        $mots = array_filter(explode(' ', $s), fn ($w) => strlen($w) >= 2 || ctype_digit($w));
        $mots = array_map(fn ($w) => $w === 'GROUPE' ? 'GROUP' : (strlen($w) >= 5 && str_ends_with($w, 'S') ? substr($w, 0, -1) : $w), $mots);
        return implode('', $mots);
    }
}
