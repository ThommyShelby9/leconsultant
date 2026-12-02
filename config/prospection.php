<?php

/*
 * Prospection des entreprises des marchés publics (02/12/2026) : l'équipe saisit le contact de l'entreprise et envoie
 * l'e-mail de présentation depuis l'administration. Plafond quotidien pour protéger la réputation du domaine d'envoi.
 */
return [
    'par_jour' => (int) env('PROSPECTION_PAR_JOUR', 10),
    'from' => env('PROSPECTION_FROM', env('MAIL_FROM_ADDRESS')),
    'from_nom' => env('PROSPECTION_FROM_NOM', 'Le Consultant'),
    'portail' => env('PROSPECTION_PORTAIL', 'https://api.marches-publics.bj/v2/api/'),
];
