<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Abonnement en cours d'un client (date de fin non dépassée, abonnement non arrêté). */
class Subscription
{
    public static function active(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }
        return DB::table('abonnements')->where('idUser', $userId)->where('dateFin', '>=', now())
            ->where(fn ($q) => $q->where('stop', false)->orWhereNull('stop'))->exists();
    }
}
