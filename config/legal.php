<?php

/*
 * Informations légales affichées dans les mentions légales, les CGV et la politique de confidentialité.
 * Une valeur vide n'est pas affichée. Ne jamais y mettre le téléphone du domicile figurant sur l'extrait RCCM.
 */
return [
    'site' => env('LEGAL_SITE', 'leconsultant.bj'),
    'editeur' => [
        'nom' => env('LEGAL_EDITEUR', 'ONE POINT COMMUNICATION'),
        'forme' => env('LEGAL_FORME', ''),            // ex. : SARL, Entreprise individuelle
        'capital' => env('LEGAL_CAPITAL', ''),
        'rccm' => env('LEGAL_RCCM', ''),
        'ifu' => env('LEGAL_IFU', ''),
        'adresse' => env('LEGAL_ADRESSE', ''),
        'email' => env('LEGAL_EMAIL', 'contact@leconsultant.bj'),
        'telephone' => env('LEGAL_TELEPHONE', ''),     // numéro professionnel uniquement
        'directeur_publication' => env('LEGAL_DIRECTEUR', ''),
    ],
    'hebergeur' => [
        'nom' => env('LEGAL_HEBERGEUR', ''),
        'adresse' => env('LEGAL_HEBERGEUR_ADRESSE', ''),
        'site' => env('LEGAL_HEBERGEUR_SITE', ''),
    ],
    'mise_a_jour' => env('LEGAL_MAJ', '28 novembre 2026'),
    'juridiction' => env('LEGAL_JURIDICTION', 'Cotonou'),
];
