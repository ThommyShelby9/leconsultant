<?php

use Illuminate\Support\Facades\Schedule;

// Expiration des abonnements, chaque nuit à 1 h.
Schedule::command('abonnement:expire')->dailyAt('01:00');

// Alertes : nouvelles offres envoyées chaque minute (jamais pendant la publication : 2 minutes sans modification).
Schedule::command('alertes:envoyer')->everyMinute()->withoutOverlapping(10);
// Rattrapage : offres encore ouvertes pour une alerte nouvelle, réactivée ou un abonnement récent (01/12/2026).
Schedule::command('alertes:rattrapage')->everyFiveMinutes()->withoutOverlapping(15);

// Collecte automatique des avis (3 fois par jour, heure du Bénin) : propositions soumises à l'approbation de l'équipe.
Schedule::command('collecte:lancer --publier')->dailyAt('06:00')->timezone('Africa/Porto-Novo')->withoutOverlapping(120);
Schedule::command('collecte:lancer --publier')->dailyAt('12:00')->timezone('Africa/Porto-Novo')->withoutOverlapping(120);
Schedule::command('collecte:lancer --publier')->dailyAt('18:00')->timezone('Africa/Porto-Novo')->withoutOverlapping(120);
// Second contrôle des doublons des offres collectées (offres saisies à la main entre deux collectes).
Schedule::command('collecte:doublons')->hourly()->withoutOverlapping(30);
// Référentiels : nouvelles autorités contractantes du portail national (chaque lundi).
Schedule::command('referentiels:synchroniser')->weeklyOn(1, '05:30')->timezone('Africa/Porto-Novo')->withoutOverlapping(60);

// Relances des inscrits sans abonnement (aperçu des offres qui correspondent à leur alerte) : chaque heure,
// la commande n'envoie qu'entre 8 h et 20 h (Bénin), au plus 3 fois par personne (J, J+3, J+10).
Schedule::command('relances:abonnement')->hourlyAt(15)->withoutOverlapping(30);

// Prospection (02/12/2026) : la liste des entreprises des marchés publics est recueillie chaque nuit ; l'équipe saisit
// les contacts et envoie les e-mails depuis l'administration.
Schedule::command('prospection:collecter')->dailyAt('05:30')->timezone('Africa/Porto-Novo')->withoutOverlapping(120);

// Paiements PayPlus abandonnés (03/12/2026) : vérifiés puis clos après l'expiration de la facture.
Schedule::command('paiements:expirer')->everyFifteenMinutes()->withoutOverlapping(30);
Schedule::command('prospection:suivi')->everyThirtyMinutes()->withoutOverlapping(30);
