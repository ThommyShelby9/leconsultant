<?php

use Illuminate\Support\Facades\Schedule;

// Expiration des abonnements, chaque nuit à 1 h.
Schedule::command('abonnement:expire')->dailyAt('01:00');
