<?php

namespace App\Support;

/**
 * Référentiel tiré du code des marchés publics du Bénin (loi n° 2020-26 du 29 septembre 2020, décrets n° 2020-599
 * « seuils » et n° 2020-605 « sollicitation de prix » du 23 décembre 2020, version publiée par l'ARMP).
 * Sert à structurer les offres et à rendre les alertes précises.
 */
class MarchesPublics
{
    /** Nature du marché (catégories légales). */
    public const NATURES = [
        'travaux' => 'Travaux',
        'fournitures' => 'Fournitures',
        'services' => 'Services courants',
        'pi_cabinet' => 'Prestations intellectuelles (cabinets)',
        'pi_individuel' => 'Prestations intellectuelles (consultants individuels)',
    ];

    /** Procédure de passation (loi 2020-26, art. 28 à 37 ; décret 2020-605). */
    public const PROCEDURES = [
        'aoo' => 'Appel d\'offres ouvert',
        'aoo_preq' => 'Appel d\'offres ouvert avec préqualification',
        'aoo_2e' => 'Appel d\'offres ouvert en deux étapes',
        'concours' => 'Appel d\'offres avec concours',
        'aor' => 'Appel d\'offres restreint',
        'drp' => 'Demande de renseignements et de prix',
        'dc' => 'Demande de cotation',
        'ami' => 'Avis à manifestation d\'intérêt',
        'dp' => 'Demande de propositions',
        'gre_a_gre' => 'Gré à gré (entente directe)',
        'agpm' => 'Avis général de passation (indicatif)',
        'autre' => 'Autre procédure',
    ];

    /** Portée de la mise en concurrence. */
    public const PORTEES = [
        'national' => 'Nationale',
        'international' => 'Internationale ou communautaire',
    ];

    /** Origine du financement. */
    public const FINANCEMENTS = [
        'national' => 'Budget national ou local',
        'exterieur' => 'Partenaires extérieurs (Banque mondiale, BAD, UE…)',
        'mixte' => 'Mixte',
    ];

    public static function label(array $ref, ?string $key): ?string
    {
        return $key !== null && $key !== '' ? ($ref[$key] ?? $key) : null;
    }
}
