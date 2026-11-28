<?php

namespace App\Services\Collecte;

use App\Services\Ia\ClaudeClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Outil « journal papier » : photos ou scans de pages (journaux, affiches, courriers) → OCR Tesseract → découpage de
 * la page en avis → extraction des champs → contrôle des doublons → file d'approbation (Offres collectées).
 * Claude n'intervient que si l'équipe le demande, et seulement pour un avis dont l'OCR n'a pas trouvé l'essentiel.
 */
class LecteurJournal
{
    /** Début d'un avis dans une page : intitulés réglementaires (code des marchés publics, art. 29 et 48). */
    private const DEBUT_AVIS = '/^\s*(?:A\s*V\s*I\s*S\s+(?:D.\s*APPEL|DE\s+(?:MARCH|SOLLICITATION|MANIFESTATION|PR[EÉ]QUALIFICATION|RECRUTEMENT|CONSULTATION|DEMANDE|RELANCE)|A\s+MANIFESTATION|G[EÉ]N[EÉ]RAL|RECTIFICATIF|D.ATTRIBUTION)'
        . '|APPEL\s+(?:D.OFFRES|PUBLIC|[AÀ]\s+(?:MANIFESTATION|CANDIDATURES?))|DEMANDE\s+DE\s+(?:COTATION|RENSEIGNEMENTS|PROPOSITIONS?)|SOLLICITATION\s+DE\s+MANIFESTATION'
        . '|MANIFESTATION\s+D.INT[EÉ]R[EÊ]T|COMMUNIQU[EÉ])\b/u';

    public function __construct(private Ocr $ocr, private Extracteur $extracteur, private Collecteur $collecteur, private ClaudeClient $claude) {}

    /**
     * @param  UploadedFile[]  $fichiers
     * @return array{pages: int, avis: int, nouveaux: int, doublons: int, ia: int}
     */
    public function lire(array $fichiers, string $publication, bool $iaSiBesoin): array
    {
        $src = $this->source();
        $stats = ['pages' => 0, 'avis' => 0, 'nouveaux' => 0, 'doublons' => 0, 'ia' => 0];
        foreach ($fichiers as $f) {
            $empreinteFichier = hash_file('sha256', $f->getRealPath());
            [$texte, $pdf] = $this->ocrFichier($f);
            $stats['pages'] += max(1, substr_count($texte, "\f") + 1);
            foreach ($this->decouper($texte) as $i => $bloc) {
                $empreinte = hash('sha256', 'journal|' . $empreinteFichier . '|' . $i);
                if (DB::table('offres_proposees')->where('empreinte', $empreinte)->exists()) {
                    continue; // page déjà déposée
                }
                $stats['avis']++;
                [$d, $confiance] = $this->extracteur->sansIa($bloc);
                $methode = 'parseur';
                if ($iaSiBesoin && (empty($d['titre']) || empty($d['date_limite'])) && $this->claude->disponible()) {
                    [$ia, $confIa] = $this->extracteur->avecIa($bloc, null);
                    if (($ia['est_avis'] ?? true) === false) {
                        continue;
                    }
                    $d = array_merge($d, array_filter($ia, fn ($v) => $v !== null && $v !== ''));
                    $confiance = max($confiance, $confIa);
                    $methode = 'ia';
                    $stats['ia']++;
                }
                $d['titre'] ??= $this->titreDeSecours($bloc);
                $d['publication'] = $publication;
                $nouveau = $this->collecteur->proposer($src->id, null, $empreinte, $d, $bloc, $pdf, $methode, $confiance);
                $nouveau ? $stats['nouveaux']++ : $stats['doublons']++;
            }
        }
        DB::table('collecte_sources')->where('id', $src->id)->update(['dernier_passage' => now(), 'derniers_trouves' => $stats['nouveaux'], 'updated_at' => now()]);
        return $stats;
    }

    /** Texte OCR (pages séparées par \f) et PDF du fichier conservé en stockage privé (une photo devient un PDF consultable). */
    private function ocrFichier(UploadedFile $f): array
    {
        $dossier = 'collecte/journal';
        $nom = (string) Str::uuid();
        if (strtolower($f->getClientOriginalExtension()) === 'pdf' || $f->getMimeType() === 'application/pdf') {
            $chemin = $f->storeAs($dossier, $nom . '.pdf', 'local');
            $lu = $this->ocr->pdf(Storage::disk('local')->path($chemin), 8);
            return [$lu['texte'], $chemin];
        }
        $image = $f->storeAs($dossier, $nom . '.' . strtolower($f->getClientOriginalExtension() ?: 'jpg'), 'local');
        $abs = Storage::disk('local')->path($image);
        $texte = $this->ocr->image($abs);
        // Tesseract produit aussi un PDF consultable de la page, joint au dossier de l'offre à la publication.
        $p = new Process(['tesseract', $abs, Storage::disk('local')->path($dossier . '/' . $nom), '-l', 'fra', 'pdf']);
        $p->setTimeout(180);
        $p->run();
        Storage::disk('local')->delete($image);
        return [$texte, Storage::disk('local')->exists($dossier . '/' . $nom . '.pdf') ? $dossier . '/' . $nom . '.pdf' : null];
    }

    /** Une page de journal contient souvent plusieurs avis : découpage sur les intitulés réglementaires. @return string[] */
    public function decouper(string $texte): array
    {
        $lignes = preg_split('/\R|\f/u', $texte);
        $blocs = [];
        $courant = [];
        foreach ($lignes as $l) {
            if (preg_match(self::DEBUT_AVIS, Str::upper($l)) && $this->longueur($courant) > 250) {
                $blocs[] = $courant;
                $courant = [];
            }
            $courant[] = $l;
        }
        $blocs[] = $courant;
        $out = [];
        foreach ($blocs as $b) {
            $t = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $b)));
            // Un bloc sans vocabulaire de marché (publicité, article) est ignoré.
            if (mb_strlen($t) >= 250 && preg_match('/march[ée]|offres?|soumission|cotation|manifestation|candidat|dossier/iu', $t)) {
                $out[] = $t;
            }
        }
        return $out;
    }

    private function titreDeSecours(string $bloc): string
    {
        foreach (preg_split('/\R/u', $bloc) as $l) {
            $l = trim($l);
            if (mb_strlen($l) >= 25 && !preg_match(self::DEBUT_AVIS, Str::upper($l)) && !preg_match('/^r[ée]publique|^minist[eè]re|fraternit/iu', $l)) {
                return 'À compléter — ' . mb_substr($l, 0, 200);
            }
        }
        return 'Avis à compléter (journal)';
    }

    private function longueur(array $lignes): int
    {
        return mb_strlen(trim(implode("\n", $lignes)));
    }

    private function source(): object
    {
        $src = DB::table('collecte_sources')->where('type', 'journal')->first();
        if (!$src) {
            DB::table('collecte_sources')->insert(['nom' => 'Journaux papier (dépôt manuel)', 'url' => 'https://leconsultant.bj', 'type' => 'journal',
                'methode' => 'parseur', 'actif' => false, 'created_at' => now(), 'updated_at' => now()]);
            $src = DB::table('collecte_sources')->where('type', 'journal')->first();
        }
        return $src;
    }
}
