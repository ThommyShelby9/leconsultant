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
        'rccm' => env('LEGAL_RCCM', 'RB/COT/25 A 11 3592'),
        'ifu' => env('LEGAL_IFU', '0202214042195'),
        'adresse' => env('LEGAL_ADRESSE', 'Cotonou, République du Bénin'),
        'email' => env('LEGAL_EMAIL', 'contact.onepointcom@gmail.com'),
        'telephone' => env('LEGAL_TELEPHONE', '+229 01 59 28 92 08'),     // numéro professionnel uniquement
        'directeur_publication' => env('LEGAL_DIRECTEUR', 'Aaron Arwing AGOSSOU'),
    ],
    'hebergeur' => [
        'nom' => env('LEGAL_HEBERGEUR', 'Hostinger'),
        'adresse' => env('LEGAL_HEBERGEUR_ADRESSE', 'serveur situé en France'),
        'site' => env('LEGAL_HEBERGEUR_SITE', 'www.hostinger.fr'),
    ],
    'mise_a_jour' => env('LEGAL_MAJ', '28 novembre 2026'),
    'juridiction' => env('LEGAL_JURIDICTION', 'Cotonou'),
];
