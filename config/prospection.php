<?php

/*
 * Prospection des entreprises des marchés publics (02/12/2026).
 * validation « manuelle » : seuls les prospects validés dans l'administration reçoivent l'e-mail ;
 * « auto » : les contacts trouvés avec une confiance haute partent sans validation.
 */
return [
    'par_jour' => (int) env('PROSPECTION_PAR_JOUR', 10),
    'recherches_par_jour' => (int) env('PROSPECTION_RECHERCHES_PAR_JOUR', 15),   // contacts recherchés sur le web chaque jour
    'recherches_mois' => (int) env('PROSPECTION_RECHERCHES_MOIS', 1800),         // plafond mensuel des recherches (offre gratuite Brave : 2 000)
    'brave_key' => env('PROSPECTION_BRAVE_KEY', ''),                             // clé de l'API Brave Search (search.brave.com/api)
    'validation' => env('PROSPECTION_VALIDATION', 'manuelle'),                   // manuelle | auto
    'relance_jours' => (int) env('PROSPECTION_RELANCE_JOURS', 7),
    'from' => env('PROSPECTION_FROM', env('MAIL_FROM_ADDRESS')),
    'from_nom' => env('PROSPECTION_FROM_NOM', 'Le Consultant'),
    'portail' => env('PROSPECTION_PORTAIL', 'https://api.marches-publics.bj/v2/api/'),
];
