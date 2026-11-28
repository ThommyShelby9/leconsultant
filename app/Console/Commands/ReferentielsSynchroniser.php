<?php

namespace App\Console\Commands;

use App\Services\Collecte\Doublons;
use App\Support\MarchesPublics;
use App\Support\Referentiels;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Peuple et tient à jour les référentiels : communes, catégories et autorités contractantes (portail national des
 * marchés publics), procédures, secteurs d'activité, sources. Sans risque à relancer : rien n'est supprimé, un élément
 * existant (même nom ou même sigle) est complété, jamais renommé.
 */
class ReferentielsSynchroniser extends Command
{
    protected $signature = 'referentiels:synchroniser {--sans-portail : ne pas interroger le portail des marchés publics}';
    protected $description = 'Peuple les communes, catégories, autorités contractantes, procédures, secteurs et sources.';

    private const API = 'https://api.marches-publics.bj/v2/api/portail/';
    private const AGENT = 'LeConsultantBot/1.0 (+https://leconsultant.bj ; veille des marches publics)';

    public function handle(): int
    {
        $this->communes();
        $categories = $this->categories();
        $this->types('marche', array_values(MarchesPublics::PROCEDURES));
        $this->types('activite', Referentiels::SECTEURS);
        $this->types('source', Referentiels::SOURCES);
        if (!$this->option('sans-portail')) {
            $this->autorites($categories);
        }
        return self::SUCCESS;
    }

    private function communes(): void
    {
        $n = 0;
        foreach (Referentiels::COMMUNES as $dep => $communes) {
            $depId = DB::table('localites')->where('nom', $dep)->value('id')
                ?? DB::table('localites')->insertGetId(['nom' => $dep, 'type' => 'departement', 'ordre' => 0, 'actif' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($communes as $i => $c) {
                // Le Littoral n'a qu'une commune, Cotonou : elle est créée comme les autres, rattachée au département.
                $existe = DB::table('localites')->where('nom', $c)->first();
                if ($existe) {
                    DB::table('localites')->where('id', $existe->id)->whereNull('parent_id')->where('type', 'commune')->update(['parent_id' => $depId]);
                    continue;
                }
                DB::table('localites')->insert(['nom' => $c, 'type' => 'commune', 'parent_id' => $depId, 'ordre' => 100 + $i, 'actif' => true, 'created_at' => now(), 'updated_at' => now()]);
                $n++;
            }
        }
        $this->line("Communes : {$n} ajoutée(s), " . DB::table('localites')->where('type', 'commune')->count() . ' au total.');
    }

    /** @return array<string, int> code → id de catégorie */
    private function categories(): array
    {
        $alias = ['ADMPUB' => ['ministeres', 'administration publique'], 'CT' => ['communes', 'mairies', 'collectivites locales'],
            'SE' => ['societes d etat', 'societes et offices d etat'], 'SAO' => ['agences', 'offices', 'agences et offices'], 'PP' => ['projets', 'projets et programmes'],
            'IE' => ['institutions'], 'DEP' => ['prefectures', 'departements'], 'PTF' => ['partenaires', 'bailleurs'], 'PRIVE' => ['prive', 'ong']];
        $norm = fn ($s) => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii((string) $s))));
        $admin = (int) (DB::table('administrateurs')->orderBy('id')->value('id') ?? 1);
        $ids = [];
        $n = 0;
        $ordre = 0;
        foreach (Referentiels::CATEGORIES as $code => $titre) {
            $ordre++;
            $cat = DB::table('categories')->where('code', $code)->first()
                ?? DB::table('categories')->get()->first(fn ($c) => !$c->code && in_array($norm($c->title), array_merge([$norm($titre)], $alias[$code] ?? []), true));
            if ($cat) {
                DB::table('categories')->where('id', $cat->id)->update(['code' => $code, 'ordre' => $ordre]);
                $ids[$code] = $cat->id;
                continue;
            }
            $ids[$code] = DB::table('categories')->insertGetId(['title' => $titre, 'abreviation' => $code, 'code' => $code, 'ordre' => $ordre, 'admin_id' => $admin,
                'created_at' => now(), 'updated_at' => now()]);
            $n++;
        }
        $this->line("Catégories d'autorités : {$n} ajoutée(s), " . count($ids) . ' reliées au portail.');
        return $ids;
    }

    private function types(string $usage, array $titres): void
    {
        $existants = DB::table('types')->where('useFor', $usage)->pluck('title')->map(fn ($t) => mb_strtolower(trim($t)))->all();
        $n = 0;
        foreach ($titres as $t) {
            if (!in_array(mb_strtolower($t), $existants, true)) {
                DB::table('types')->insert(['title' => $t, 'useFor' => $usage, 'isDel' => 0, 'created_at' => now(), 'updated_at' => now()]);
                $n++;
            }
        }
        $libelle = ['marche' => 'Types de marché (procédures)', 'activite' => 'Secteurs d\'activité', 'source' => 'Sources'][$usage];
        $this->line("{$libelle} : {$n} ajouté(s), " . DB::table('types')->where('useFor', $usage)->count() . ' au total.');
    }

    /** Autorités contractantes du portail national (548 environ). Les e-mails et téléphones de l'API, factices, sont ignorés. */
    private function autorites(array $categories): void
    {
        $r = Http::withHeaders(['User-Agent' => self::AGENT])->timeout(90)->retry(2, 3000, throw: false)->get(self::API . 'autoritecontractante');
        if (!$r->successful() || !is_array($r->json())) {
            $this->error('Portail des marchés publics injoignable (HTTP ' . $r->status() . ') : autorités non synchronisées.');
            return;
        }
        $admin = (int) (DB::table('administrateurs')->orderBy('id')->value('id') ?? 1);
        $localites = DB::table('localites')->get(['id', 'nom', 'type']);
        $existantes = DB::table('autorites')->get(['id', 'portail_id', 'name', 'abreviation', 'categ_id', 'localite_id']);
        $norm = fn ($s) => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii((string) $s))));
        $ajout = $liees = 0;

        foreach ($r->json() as $ac) {
            $nom = trim(preg_replace('/\s+/u', ' ', (string) ($ac['denomination'] ?? '')));
            $sigle = trim((string) ($ac['sigle'] ?? ''));
            if ($nom === '' || empty($ac['id'])) {
                continue;
            }
            $code = $ac['typeautorite']['code'] ?? null;
            $categ = $categories[$code] ?? ($categories['SAO'] ?? null);
            $loc = $this->localiteDe($nom, $code, $localites, $norm);

            $ex = $existantes->firstWhere('portail_id', $ac['id'])
                ?? $existantes->first(fn ($e) => !$e->portail_id && $norm($e->name) === $norm($nom))
                ?? $existantes->first(fn ($e) => !$e->portail_id && $sigle !== '' && strcasecmp(trim((string) $e->abreviation), $sigle) === 0
                    && Doublons::ressemblance($e->name, $nom) >= 0.5);
            if ($ex) {
                // Autorité déjà connue : reliée au portail et complétée, sans toucher au nom saisi par l'équipe.
                DB::table('autorites')->where('id', $ex->id)->update(array_filter([
                    'portail_id' => $ex->portail_id ? null : $ac['id'], 'categ_id' => $ex->categ_id ?: $categ,
                    'localite_id' => $ex->localite_id ?: $loc?->id, 'abreviation' => $ex->abreviation ?: $sigle,
                ]) + ['updated_at' => now()]);
                $ex->portail_id = $ac['id'];
                $liees++;
                continue;
            }
            if (!$categ) {
                continue;
            }
            DB::table('autorites')->insert(['portail_id' => $ac['id'], 'categ_id' => $categ, 'name' => mb_substr($nom, 0, 255), 'abreviation' => mb_substr($sigle, 0, 255),
                'localisation' => $loc?->nom ?? 'Bénin', 'localite_id' => $loc?->id, 'contact' => 0, 'email' => null, 'logo' => null, 'admin_id' => $admin,
                'created_at' => now(), 'updated_at' => now()]);
            $ajout++;
        }
        $this->line("Autorités contractantes : {$ajout} ajoutée(s), {$liees} déjà connue(s) reliée(s) au portail, " . DB::table('autorites')->count() . ' au total.');
    }

    /** Commune ou département d'une autorité locale (« Mairie d'Abomey-Calavi », « Préfecture de l'Atlantique »). */
    private function localiteDe(string $nom, ?string $code, $localites, callable $norm): ?object
    {
        if (!in_array($code, ['CT', 'CSP', 'DEP', 'CL'], true)) {
            return null;
        }
        $n = ' ' . $norm($nom) . ' ';
        $candidates = $localites->sortByDesc(fn ($l) => mb_strlen($l->nom)); // « Abomey-Calavi » avant « Abomey »
        $type = $code === 'DEP' ? 'departement' : null;
        return $candidates->first(fn ($l) => (!$type || $l->type === $type) && str_contains($n, ' ' . $norm($l->nom) . ' '));
    }
}
