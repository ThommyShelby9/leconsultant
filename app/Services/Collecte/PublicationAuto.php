<?php

namespace App\Services\Collecte;

use App\Models\Offre;
use App\Support\MarchesPublics;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Publication des offres collectées qui passent le contrôle qualité. Un avis n'est publié que s'il est ouvert, complet
 * (référence, autorité reconnue dans le référentiel, date et heure), non doublon, et concerne le Bénin. Le type de marché
 * vient de la procédure, le secteur d'activité du vocabulaire de l'objet. Le reste attend une relecture humaine.
 */
class PublicationAuto
{
    /** Secteur d'activité (référentiel « activite ») selon le vocabulaire de l'objet ; le titre compte double. */
    private const SECTEURS = [
        'Routes, ouvrages d\'art et voirie' => ['route', 'voirie', 'pont ', 'chaussee', 'pavage', 'bitum', 'piste', 'ouvrage d\'art', 'caniveau'],
        'Eau, hydraulique et assainissement' => ['eau potable', 'reseau d\'eau', 'forage', 'hydraul', 'adduction', 'assainissement', 'latrine', 'toilettes', 'puits', 'chateau d\'eau', 'aep'],
        'Énergie et électricité' => ['electri', 'energie', 'solaire', 'groupe electrogene', 'groupes electrogenes', 'photovolt', 'cable', 'compteur', 'transformateur', 'eclairage'],
        'Informatique, logiciels et télécoms' => ['informatique', 'logiciel', 'ordinateur', 'serveur', 'licence', 'numerique', 'telecom', 'internet', 'fibre', 'site web', 'digital', 'impression de copies', 'numerisation', 'systeme d\'information'],
        'Santé, pharmacie et matériel médical' => ['sante', 'medic', 'pharma', 'hopital', 'hospitalier', 'vaccin', 'laboratoire', 'sanitaire', 'chu'],
        'Éducation et formation' => ['ecole', 'scolaire', 'education', 'formation', 'enseignement', 'salle de classe', 'universit', 'lycee', 'college'],
        'Agriculture, élevage et pêche' => ['agric', 'elevage', 'peche', 'semence', 'engrais', 'betail', 'lait', 'pastora', 'agro', 'irrigation', 'maraich', 'hortic', 'sechage'],
        'Environnement, forêts et cadre de vie' => ['environnement', 'reboisement', 'foret', 'dechet', 'ordures', 'espace vert', 'climat', 'impact environnemental'],
        'Transport, logistique et véhicules' => ['vehicule', 'camion', 'moto', 'transport', 'logistique', 'pneu', 'carburant', 'camionnette', 'tricycle'],
        'Engins et équipements industriels' => ['engin', 'equipement industriel', 'machine', 'outillage', 'bouee', 'balisage', 'appareils de mesure', 'kits anti-fraude'],
        'Fournitures de bureau et consommables' => ['fournitures de bureau', 'fourniture de bureau', 'consommable', 'papier', 'toner', 'cartouche'],
        'Mobilier et équipement de bureau' => ['mobilier', 'meuble', 'climatiseur', 'climatisation'],
        'Imprimerie, édition et supports de communication' => ['imprimerie', 'impression', 'edition', 'cachet', 'supports de communication', 'affiche'],
        'Communication, événementiel et médias' => ['communication', 'evenement', 'media', 'sensibilisation', 'campagne', 'publicite'],
        'Études, conseil et ingénierie' => ['etude', 'consultant', 'cabinet', 'conseil', 'ingenierie', 'faisabilite', 'assistance technique', 'maitrise d\'oeuvre', 'controle et surveillance', 'suivi et controle', 'expertise', 'levés', 'leves'],
        'Audit, comptabilité et finance' => ['audit', 'comptab', 'commissaire aux comptes', 'gestionnaire', 'fonds d\'', 'financier'],
        'Juridique et assurances' => ['assurance', 'juridique', 'avocat', 'notaire'],
        'Sécurité et gardiennage' => ['gardiennage', 'surveillance des sites', 'securite', 'vigile'],
        'Nettoyage, entretien et maintenance' => ['nettoyage', 'entretien', 'maintenance', 'reparation'],
        'Restauration, hôtellerie et vivres' => ['restauration', 'repas', 'vivres', 'hotel', 'pause-cafe', 'traiteur'],
        'Habillement et textile' => ['tenue', 'uniforme', 'habillement', 'textile', 'tissu'],
        'Recherche et statistiques' => ['recherche', 'enquete', 'statistique', 'recensement', 'collecte de donnees'],
        'Social, humanitaire et développement communautaire' => ['social', 'humanitaire', 'communautaire', 'femmes', 'jeunes', 'vulnerable'],
        'Bâtiment et génie civil' => ['construction', 'batiment', 'rehabilitation', 'refection', 'amenagement', 'genie civil', 'travaux', 'magasin', 'cloture', 'siege', 'bureaux'],
    ];

    /** Sources dont l'autorité contractante est connue d'avance (sigle dans le référentiel). */
    private const AUTORITE_DE_LA_SOURCE = ['SBEE' => 'SBEE', 'SONEB' => 'SONEB', 'Port autonome' => 'PAC'];

    /** Sources régionales ou agrégateurs : l'avis doit mentionner le Bénin. */
    private const SOURCES_A_FILTRER = ['BOAD', 'cDiscussion'];

    private ?\Illuminate\Support\Collection $autorites = null;

    /** @return array{publiees: int, addenda: int, a_relire: array<string, int>} */
    public function executer(bool $simulation = false, ?int $adminId = null): array
    {
        $res = ['publiees' => 0, 'addenda' => 0, 'a_relire' => []];
        $props = DB::table('offres_proposees')->leftJoin('collecte_sources', 'collecte_sources.id', '=', 'offres_proposees.source_id')
            ->where('offres_proposees.statut', 'en_attente')->orderBy('offres_proposees.id')
            ->get(['offres_proposees.*', 'collecte_sources.nom as source_nom']);
        foreach ($props as $p) {
            $d = json_decode($p->donnees, true) ?: [];
            $motif = null;
            $offre = $this->preparer($p, $d, $motif);
            if (!$offre) {
                $res['a_relire'][$motif] = ($res['a_relire'][$motif] ?? 0) + 1;
                continue;
            }
            if ($simulation) {
                $offre === 'addendum' ? $res['addenda']++ : $res['publiees']++;
                continue;
            }
            DB::transaction(function () use ($p, $d, $offre, $adminId, &$res) {
                if ($offre === 'addendum') {
                    $this->appliquerAddendum($p, $d, $adminId);
                    $res['addenda']++;
                    return;
                }
                $this->publier($p, $offre, $adminId);
                $res['publiees']++;
            });
        }
        arsort($res['a_relire']);
        return $res;
    }

    /** @return array|string|null champs de l'offre, « addendum », ou null (motif renseigné) */
    private function preparer(object $p, array $d, ?string &$motif)
    {
        if (!empty($d['modificatif'])) {
            if ($p->doublon_offre_id && (!empty($d['date_limite']) || !empty($d['date_ouverture']))) {
                return 'addendum';
            }
            $motif = 'Addendum sans offre d\'origine en ligne';
            return null;
        }
        if ($p->doublon_motif) {
            $motif = 'Doublon probable à vérifier';
            return null;
        }
        $texte = Str::ascii(mb_strtolower($p->titre . ' ' . $p->texte));
        foreach (self::SOURCES_A_FILTRER as $s) {
            if (str_contains((string) $p->source_nom, $s) && !preg_match('/benin|cotonou|porto-novo|parakou/', $texte)) {
                $motif = 'Avis hors Bénin (' . $s . ')';
                return null;
            }
        }
        $dateLimite = $d['date_limite'] ?? null;
        if (!$dateLimite) {
            $motif = 'Date limite non lue';
            return null;
        }
        if ($dateLimite < now()->toDateString()) {
            $motif = 'Avis clos';
            return null;
        }
        // Heure relue avec la règle actuelle (heure voisine de la date limite), sauf portail national (heure fournie par l'API).
        if (!str_contains((string) $p->source_nom, 'Portail') && $p->texte) {
            $d['heure_limite'] = app(Extracteur::class)->sansIa($p->texte)[0]['heure_limite'] ?? null;
        }
        $heure = $d['heure_ouverture'] ?? ($d['heure_limite'] ?? null);
        if (!$heure || !preg_match('/^\d{2}:\d{2}$/', $heure)) {
            $motif = 'Heure non lue';
            return null;
        }
        if (empty($d['reference'])) {
            $motif = 'Référence non lue';
            return null;
        }
        $ac = $this->autorite($d, $p);
        if (!$ac) {
            $motif = 'Autorité non reconnue';
            return null;
        }
        // Secteur choisi à la relecture (secteur_id dans les données), sinon déduit du vocabulaire de l'objet.
        $secteur = !empty($d['secteur_id']) ? (int) $d['secteur_id'] : $this->secteur($p->titre, (string) $p->texte, $d['nature'] ?? null);
        if (!$secteur) {
            $motif = 'Secteur indéterminé';
            return null;
        }
        $procedure = $d['procedure'] ?? 'autre';
        $marche = DB::table('types')->where('useFor', 'marche')->where('title', MarchesPublics::PROCEDURES[$procedure] ?? MarchesPublics::PROCEDURES['autre'])->value('id');
        $dateOuv = $d['date_ouverture'] ?? $dateLimite;
        if ($dateOuv < $dateLimite) {
            $dateOuv = $dateLimite;
        }
        return [
            'titre' => mb_substr(Extracteur::propre($p->titre), 0, 255), 'reference' => mb_substr($d['reference'], 0, 60),
            'lieu_depot' => mb_substr($d['lieu_depot'] ?? ($d['lieu_consultation'] ?? 'Voir l\'avis d\'appel d\'offres'), 0, 255),
            'ac_id' => $ac->id, 'categ_id' => $ac->categ_id, 'localite_id' => $ac->localite_id, 'domaine_activity' => $secteur, 'marche' => $marche,
            'source_id' => $this->source((string) $p->source_nom), 'dateExpiration' => $dateLimite, 'dateOuverture' => $dateOuv,
            'heureOuverture' => $d['heure_ouverture'] ?? $heure, 'heure_limite' => $d['heure_limite'] ?? null,
            'nature' => $d['nature'] ?? null, 'procedure' => $d['procedure'] ?? null, 'portee' => $d['portee'] ?? null,
            'financement_type' => $d['financement_type'] ?? null, 'financement' => isset($d['financement']) ? mb_substr($d['financement'], 0, 255) : null,
            'caution' => isset($d['caution']) ? mb_substr($d['caution'], 0, 255) : null, 'nb_lots' => $d['nb_lots'] ?? null,
            'lieu_consultation' => $d['lieu_consultation'] ?? null, 'reserve_mpme' => !empty($d['reserve_mpme']),
            'source_url' => $p->url && filter_var($p->url, FILTER_VALIDATE_URL) ? mb_substr($p->url, 0, 500) : null,
        ];
    }

    private function publier(object $p, array $o, ?int $adminId): void
    {
        $offre = new Offre();
        foreach (array_diff_key($o, ['marche' => 1]) as $k => $v) {
            $offre->$k = $v;
        }
        $offre->service = '';
        $offre->datePublication = now()->toDateString();
        $offre->writeBy = $adminId;
        $offre->fichier = '';
        if ($p->fichier && Storage::disk('local')->exists($p->fichier)) {
            $offre->fichier = 'offres/' . basename($p->fichier);
            Storage::disk('local')->move($p->fichier, $offre->fichier);
        }
        $offre->save();
        if ($o['marche']) {
            DB::table('offre_type')->insert(['offre_id' => $offre->id, 'type_id' => $o['marche'], 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('offres_proposees')->where('id', $p->id)->update(['statut' => 'approuvee', 'offre_id' => $offre->id, 'revue_par' => $adminId,
            'revue_le' => now(), 'updated_at' => now()]);
    }

    private function appliquerAddendum(object $p, array $d, ?int $adminId): void
    {
        $maj = array_filter(['dateExpiration' => $d['date_limite'] ?? null, 'heure_limite' => $d['heure_limite'] ?? null,
            'dateOuverture' => $d['date_ouverture'] ?? null, 'heureOuverture' => $d['heure_ouverture'] ?? null], fn ($v) => $v !== null && $v !== '');
        DB::table('offres')->where('id', $p->doublon_offre_id)->update($maj + ['updated_at' => now()]);
        DB::table('offres_proposees')->where('id', $p->id)->update(['statut' => 'approuvee', 'offre_id' => $p->doublon_offre_id, 'revue_par' => $adminId,
            'revue_le' => now(), 'updated_at' => now()]);
    }

    /** Autorité du référentiel : identifiant du portail, autorité propre à la source, sigle, puis nom ressemblant. */
    private function autorite(array $d, object $p): ?object
    {
        $this->autorites ??= DB::table('autorites')->get(['id', 'name', 'abreviation', 'categ_id', 'localite_id', 'portail_id']);
        $parSigle = fn (?string $s) => $s && mb_strlen(trim($s)) >= 3
            ? $this->autorites->first(fn ($a) => strcasecmp(trim((string) $a->abreviation), trim($s)) === 0) : null;
        if (!empty($d['autorite_portail_id']) && ($a = $this->autorites->firstWhere('portail_id', $d['autorite_portail_id']))) {
            return $a;
        }
        // « SoBIMaF : AVIS… » : sigle en tête du titre.
        if (preg_match('/^\s*([A-Za-z]{3,10})\s*:/u', $p->titre, $m)) {
            return $parSigle($m[1]); // autorité annoncée en tête : elle seule, sinon relecture humaine
        }
        foreach (self::AUTORITE_DE_LA_SOURCE as $nom => $sigle) {
            if (str_contains((string) $p->source_nom, $nom) && ($a = $parSigle($sigle))) {
                return $a;
            }
        }
        if ($a = $parSigle($d['autorite_sigle'] ?? null) ?? $parSigle($d['autorite'] ?? null)) {
            return $a;
        }
        if (!empty($d['autorite'])) {
            $best = $this->autorites->map(fn ($a) => [$a, Doublons::ressemblance($d['autorite'], $a->name)])->sortByDesc(1)->first();
            if ($best && $best[1] >= 0.75) {
                return $best[0];
            }
        }
        return null;
    }

    private function secteur(string $titre, string $texte, ?string $nature): ?int
    {
        $t = ' ' . Str::ascii(mb_strtolower($titre)) . ' ';
        $x = Str::ascii(mb_strtolower(mb_substr($texte, 0, 4000)));
        $scores = [];
        foreach (self::SECTEURS as $secteur => $mots) {
            foreach ($mots as $m) {
                $m = Str::ascii($m);
                $scores[$secteur] = ($scores[$secteur] ?? 0) + 3 * substr_count($t, $m) + min(2, substr_count($x, $m)) * 0.5;
            }
        }
        arsort($scores);
        $secteur = (reset($scores) ?: 0) >= 3 ? key($scores) : match ($nature) {
            'travaux' => 'Bâtiment et génie civil', 'pi_cabinet', 'pi_individuel' => 'Études, conseil et ingénierie', default => null,
        };
        return $secteur ? DB::table('types')->where('useFor', 'activite')->where('title', $secteur)->value('id') : null;
    }

    private function source(string $nom): ?int
    {
        $titre = match (true) {
            str_contains($nom, 'Portail') => 'Portail des marchés publics (marches-publics.bj)',
            str_contains($nom, 'SBEE') => 'SBEE', str_contains($nom, 'SONEB') => 'SONEB', str_contains($nom, 'Port autonome') => 'Port autonome de Cotonou',
            str_contains($nom, 'BOAD') => 'BOAD', str_contains($nom, 'SIMAU') => 'SIMAU', str_contains($nom, 'cDiscussion') => 'cDiscussion',
            str_contains($nom, 'Journaux') => 'La Nation', default => null,
        };
        return $titre ? DB::table('types')->where('useFor', 'source')->where('title', $titre)->value('id') : null;
    }
}
