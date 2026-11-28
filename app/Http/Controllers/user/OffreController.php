<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\Autorite;
use Illuminate\Http\Request;


use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

use App\Models\Offre;
use App\Models\Type;
use App\Support\Alert;

class OffreController extends Controller
{
    /** Dossier d'une offre (PDF) : abonnés seulement, nom de fichier sans chemin. */
    function voirFichier($file){
        if (!\App\Support\Subscription::active(auth()->id())) {
            Alert::warning('Abonnement requis', 'Abonnez-vous pour télécharger les dossiers des appels d\'offres.');
            return redirect()->route('offre');
        }
        $name = basename((string) $file);
        // Dossiers récents : stockage privé (storage/app/offres) ; anciens : public/upload_files.
        $path = collect([storage_path('app/offres/' . $name), storage_path('app/private/offres/' . $name), public_path('upload_files/' . $name)])
            ->first(fn ($p) => is_file($p));
        abort_unless($path, 404);
        return response()->file($path, ['Content-Type' => 'application/pdf']);
    }


  public function rechercher(Request $req)
  {
      return redirect()->route('offre', array_filter($req->only(['search', 'categ', 'type']), fn ($v) => $v !== null && $v !== ''));
  }


    
public function getOfferDetails($id) {
    if (!\App\Support\Subscription::active(auth()->id())) {
        return response()->json(['error' => 'Abonnement requis'], 403);
    }
    $offre = DB::table('offres')
        ->join('categories', 'offres.categ_id', 'categories.id')
        ->join('autorites', 'offres.ac_id', 'autorites.id')
        ->where('offres.id', $id)
        ->first([
            'offres.*', 
            'categories.title as categTitle', 
            'autorites.name as autName', 
            'autorites.abreviation as autAbre',
            'offres.fichier' // Ajoutez explicitement le champ file ici
        ]);

    if (!$offre) {
        return response()->json(['error' => 'Offre introuvable'], 404);
    }

    // Assurez-vous que le fichier existe dans l'enregistrement de l'offre
    $fileUrl = $offre->fichier ? route('voirFichier', ['file' => basename($offre->fichier)]) : null;

    return response()->json([
        'titre' => $offre->titre,
        'autName' => $offre->autName,
        'categTitle' => $offre->categTitle,
        'typeTitle' => $offre->typeTitle ?? 'Non spécifié',  // Si le type n'est pas spécifié
        'datePublication' => date('d M Y', strtotime($offre->datePublication)),
        'dateExpiration' => date('d M Y', strtotime($offre->dateExpiration)),
        'file' => $fileUrl
    ]);
}




    
}
