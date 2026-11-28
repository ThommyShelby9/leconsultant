<?php

use Illuminate\Support\Facades\Schedule;

// Expiration des abonnements, chaque nuit à 1 h.
Schedule::command('abonnement:expire')->dailyAt('01:00');

// Alertes : nouvelles offres envoyées chaque minute (jamais pendant la publication : 2 minutes sans modification).
Schedule::command('alertes:envoyer')->everyMinute()->withoutOverlapping(10);
