<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Déplace les dossiers PDF des offres hors du dossier public (public/upload_files → storage/app/offres), pour
 * qu'ils ne soient servis qu'aux abonnés (voirFichier). À lancer une fois après la mise en ligne de la refonte.
 */
class ProtegerDossiers extends Command
{
    protected $signature = 'offres:proteger-dossiers {--dry : liste sans déplacer}';
    protected $description = 'Range les dossiers PDF des offres hors du dossier public.';

    public function handle(): int
    {
        File::ensureDirectoryExists(storage_path('app/offres'));
        $moved = 0; $missing = 0;
        foreach (DB::table('offres')->where('fichier', '!=', '')->get(['id', 'fichier']) as $o) {
            $name = basename($o->fichier);
            $src = public_path('upload_files/' . $name);
            if (!is_file($src)) {
                $missing += is_file(storage_path('app/offres/' . $name)) ? 0 : 1;
                continue;
            }
            if (!$this->option('dry')) {
                File::move($src, storage_path('app/offres/' . $name));
                DB::table('offres')->where('id', $o->id)->update(['fichier' => 'offres/' . $name]);
            }
            $moved++;
        }
        $this->info(($this->option('dry') ? 'À déplacer : ' : 'Déplacés : ') . $moved . ' ; introuvables : ' . $missing . '.');
        return self::SUCCESS;
    }
}
