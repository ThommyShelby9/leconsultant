<?php

namespace App\Support;

/** Données de référence du Bénin et des marchés publics (communes, secteurs, sources) pour peupler les listes. */
final class Referentiels
{
    /** 77 communes par département (loi 97-028 et loi 2013-05 portant création des départements). */
    public const COMMUNES = [
        'Alibori' => ['Banikoara', 'Gogounou', 'Kandi', 'Karimama', 'Malanville', 'Ségbana'],
        'Atacora' => ['Boukoumbé', 'Cobly', 'Kérou', 'Kouandé', 'Matéri', 'Natitingou', 'Péhunco', 'Tanguiéta', 'Toucountouna'],
        'Atlantique' => ['Abomey-Calavi', 'Allada', 'Kpomassè', 'Ouidah', 'Sô-Ava', 'Toffo', 'Tori-Bossito', 'Zè'],
        'Borgou' => ['Bembèrèkè', 'Kalalé', "N'Dali", 'Nikki', 'Parakou', 'Pèrèrè', 'Sinendé', 'Tchaourou'],
        'Collines' => ['Bantè', 'Dassa-Zoumè', 'Glazoué', 'Ouèssè', 'Savalou', 'Savè'],
        'Couffo' => ['Aplahoué', 'Djakotomey', 'Dogbo', 'Klouékanmè', 'Lalo', 'Toviklin'],
        'Donga' => ['Bassila', 'Copargo', 'Djougou', 'Ouaké'],
        'Littoral' => ['Cotonou'],
        'Mono' => ['Athiémé', 'Bopa', 'Comè', 'Grand-Popo', 'Houéyogbé', 'Lokossa'],
        'Ouémé' => ['Adjarra', 'Adjohoun', 'Aguégués', 'Akpro-Missérété', 'Avrankou', 'Bonou', 'Dangbo', 'Porto-Novo', 'Sèmè-Podji'],
        'Plateau' => ['Adja-Ouèrè', 'Ifangni', 'Kétou', 'Pobè', 'Sakété'],
        'Zou' => ['Abomey', 'Agbangnizoun', 'Bohicon', 'Covè', 'Djidja', 'Ouinhi', 'Zagnanado', 'Za-Kpota', 'Zogbodomey'],
    ];

    /** Catégories d'autorités contractantes du portail national (code → libellé, ordre d'affichage). */
    public const CATEGORIES = [
        'ADMPUB' => 'Ministères (administration publique)',
        'IE' => 'Institutions de l\'État',
        'SAO' => 'Agences et offices de l\'État',
        'SE' => 'Sociétés d\'État',
        'CL' => 'Structures déconcentrées',
        'DEP' => 'Départements (préfectures)',
        'CT' => 'Communes',
        'CSP' => 'Communes à statut particulier',
        'PP' => 'Projets et programmes',
        'PTF' => 'Partenaires techniques et financiers',
        'PRIVE' => 'Entreprises, ONG et organismes privés',
    ];

    /** Secteurs d'activité (domaines) proposés pour classer les offres et cibler les alertes. */
    public const SECTEURS = [
        'Bâtiment et génie civil', 'Routes, ouvrages d\'art et voirie', 'Eau, hydraulique et assainissement', 'Énergie et électricité',
        'Informatique, logiciels et télécoms', 'Santé, pharmacie et matériel médical', 'Éducation et formation', 'Agriculture, élevage et pêche',
        'Environnement, forêts et cadre de vie', 'Transport, logistique et véhicules', 'Engins et équipements industriels',
        'Fournitures de bureau et consommables', 'Mobilier et équipement de bureau', 'Imprimerie, édition et supports de communication',
        'Communication, événementiel et médias', 'Études, conseil et ingénierie', 'Audit, comptabilité et finance', 'Juridique et assurances',
        'Sécurité et gardiennage', 'Nettoyage, entretien et maintenance', 'Restauration, hôtellerie et vivres', 'Habillement et textile',
        'Recherche et statistiques', 'Social, humanitaire et développement communautaire',
    ];

    /** Sources de publication des avis. */
    public const SOURCES = [
        'Portail des marchés publics (marches-publics.bj)', 'Journal des marchés publics', 'La Nation', 'Site de l\'autorité contractante',
        'SBEE', 'SONEB', 'Port autonome de Cotonou', 'BOAD', 'SIMAU', 'cDiscussion', 'ARMP', 'PRMP', 'Journal officiel',
    ];
}
