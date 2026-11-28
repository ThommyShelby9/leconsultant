<?php

namespace App\Support;

use App\Models\Pack;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tarifs (décision du client, novembre 2026) : prix mensuel par formule, remise selon la durée achetée,
 * limite d'alertes par formule (null = illimité), passage à la formule supérieure au prorata.
 */
class Tarifs
{
    /** Formules en vente, de la moins chère à la plus chère. */
    public static function plans(): Collection
    {
        return Pack::where('payant', true)->where('prix', '>', 0)->orderBy('prix')->get();
    }

    /** Durées proposées : [mois => remise %]. */
    public static function durees(): array
    {
        return DB::table('pack_durees')->where('actif', true)->orderBy('mois')->pluck('remise', 'mois')->map(fn ($r) => (int) $r)->all();
    }

    /** Prix d'une formule pour une durée, remise comprise (francs entiers). */
    public static function prix(Pack $pack, int $mois): int
    {
        $remise = self::durees()[$mois] ?? 0;
        return (int) round($pack->prix * $mois * (100 - $remise) / 100);
    }

    /** Abonnement en cours le plus favorable (fin la plus lointaine), avec sa formule. */
    public static function courant(?int $userId): ?object
    {
        if (!$userId) {
            return null;
        }
        return DB::table('abonnements')->leftJoin('packs', 'packs.id', '=', 'abonnements.typePack')
            ->where('abonnements.idUser', $userId)->where('abonnements.dateFin', '>=', now())
            ->where(fn ($q) => $q->where('abonnements.stop', false)->orWhereNull('abonnements.stop'))
            ->where('abonnements.dateDebut', '<=', now())
            ->orderByRaw('packs.max_alertes is null desc')->orderByDesc('abonnements.dateFin')
            ->first(['abonnements.*', 'packs.titre', 'packs.prix', 'packs.max_alertes']);
    }

    /** Fin de la dernière période payée (renouvellements compris), ou null. */
    public static function finAbonnement(?int $userId): ?Carbon
    {
        $fin = $userId ? DB::table('abonnements')->where('idUser', $userId)->where('dateFin', '>=', now())
            ->where(fn ($q) => $q->where('stop', false)->orWhereNull('stop'))->max('dateFin') : null;
        return $fin ? Carbon::parse($fin) : null;
    }

    /** Nombre maximal d'alertes actives : null = illimité ou pas d'abonnement (pas de limite tant qu'il n'est pas actif). */
    public static function maxAlertes(?int $userId): ?int
    {
        $c = self::courant($userId);
        return $c && $c->max_alertes !== null ? (int) $c->max_alertes : null;
    }

    /**
     * Passage à la formule supérieure : différence de prix mensuel, au prorata des jours restants de l'abonnement en
     * cours, avec la remise de la durée achetée. Null si rien à proposer.
     * @return array{abonnement: object, cible: Pack, montant: int, jours: int}|null
     */
    public static function devisPassage(?int $userId): ?array
    {
        $c = self::courant($userId);
        if (!$c || $c->max_alertes === null) {
            return null;
        }
        $cible = self::plans()->first(fn ($p) => $p->prix > $c->prix && $p->max_alertes === null);
        if (!$cible) {
            return null;
        }
        $jours = max(1, (int) ceil(now()->diffInHours(Carbon::parse($c->dateFin)->endOfDay()) / 24));
        $remise = self::durees()[(int) ($c->mois ?? 1)] ?? 0;
        $montant = (int) max(100, ceil(($cible->prix - $c->prix) * $jours / 30 * (100 - $remise) / 100));
        return ['abonnement' => $c, 'cible' => $cible, 'montant' => $montant, 'jours' => $jours];
    }
}
