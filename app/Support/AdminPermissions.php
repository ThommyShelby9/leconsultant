<?php

namespace App\Support;

/**
 * Permissions de l'administration (03/12/2026), sur le modèle de WhatsPAY : chaque collaborateur a un rôle, chaque rôle
 * une liste de permissions ; le super administrateur a tout et gère seul les rôles. Chaque page ou action de
 * l'administration est rattachée ici à UNE permission (ROUTES) : une route absente de cette liste est refusée à tout
 * collaborateur qui n'est pas super administrateur.
 */
class AdminPermissions
{
    /** clé => [groupe, libellé, ce que la permission permet exactement] */
    public const LISTE = [
        'offres.voir' => ['Appels d\'offres', 'Voir les appels d\'offres', 'Consulter la liste et la fiche des appels d\'offres publiés, et télécharger leurs fichiers.'],
        'offres.publier' => ['Appels d\'offres', 'Publier et modifier', 'Publier un nouvel appel d\'offres et modifier un appel d\'offres existant (les abonnés concernés reçoivent l\'alerte).'],
        'offres.supprimer' => ['Appels d\'offres', 'Supprimer', 'Supprimer définitivement un appel d\'offres publié.'],
        'collecte.relire' => ['Appels d\'offres', 'Relire les offres collectées', 'Voir les offres trouvées automatiquement, les rejeter ou préparer leur publication, et lire un journal des marchés publics.'],
        'collecte.sources' => ['Appels d\'offres', 'Gérer les sources de collecte', 'Ajouter, activer, désactiver et lancer les sites surveillés par la collecte automatique.'],
        'referentiels.gerer' => ['Référentiels', 'Gérer les référentiels', 'Créer, modifier et supprimer les autorités contractantes et leurs services, les catégories d\'autorités, les types (marchés, secteurs, sources) et les zones.'],
        'clients.voir' => ['Clients et ventes', 'Voir les clients', 'Consulter la liste des clients et leur fiche : identité, abonnements, paiements, alertes et e-mails reçus.'],
        'clients.activer' => ['Clients et ventes', 'Activer ou désactiver un client', 'Bloquer ou débloquer le compte d\'un client.'],
        'paiements.voir' => ['Clients et ventes', 'Voir les paiements', 'Consulter tous les paiements (montants, clients, états) et le chiffre d\'affaires du tableau de bord.'],
        'mails.voir' => ['Clients et ventes', 'Voir les e-mails envoyés', 'Consulter le journal des alertes et des relances envoyées aux clients.'],
        'formules.gerer' => ['Clients et ventes', 'Gérer les formules et les prix', 'Créer et modifier les formules d\'abonnement, leurs prix et leurs durées.'],
        'prospection.gerer' => ['Prospection', 'Gérer le registre des entreprises', 'Consulter le registre, ajouter une entreprise, renseigner son e-mail et son téléphone, fusionner les doublons, écarter une entreprise.'],
        'prospection.envoyer' => ['Prospection', 'Envoyer les e-mails de prospection', 'Envoyer l\'e-mail de présentation (et le rappel) à une entreprise, depuis l\'adresse du Consultant.'],
        'site.formations' => ['Site web', 'Gérer les formations', 'Publier et modifier les formations, et voir la liste des participants.'],
        'site.services' => ['Site web', 'Gérer les services du site', 'Créer, modifier, afficher ou masquer les services présentés sur le site.'],
        'collaborateurs.gerer' => ['Équipe', 'Gérer les collaborateurs', 'Créer les comptes des collaborateurs, leur attribuer un rôle (parmi ceux qui ne donnent pas plus de droits que les siens), les bloquer ou les débloquer.'],
    ];

    /** Routes accessibles à tout collaborateur connecté. */
    public const LIBRES = ['admin.home', 'admin.password', 'admin.password.save', 'admin.login', 'admin.login.store', 'admin.logout'];

    /** Nom de route (ou préfixe suivi de « * ») => permission requise. Le premier motif qui correspond s'applique. */
    public const ROUTES = [
        'admin.offre.delete' => 'offres.supprimer',
        'admin.offre.list' => 'offres.voir', 'admin.offre.see' => 'offres.voir', 'admin.offre.fichier' => 'offres.voir',
        'admin.offre.*' => 'offres.publier',
        'admin.collecte.sources*' => 'collecte.sources',
        'admin.collecte.*' => 'collecte.relire',
        'admin.ac.*' => 'referentiels.gerer', 'admin.direction.*' => 'referentiels.gerer', 'admin.categorie.*' => 'referentiels.gerer',
        'admin.ca.delete' => 'referentiels.gerer', 'admin.type.*' => 'referentiels.gerer', 'admin.da.delete' => 'referentiels.gerer',
        'admin.zone.*' => 'referentiels.gerer',
        'admin.client.toggle' => 'clients.activer',
        'admin.client.*' => 'clients.voir',
        'admin.paiement.*' => 'paiements.voir',
        'admin.mail.*' => 'mails.voir',
        'admin.pack.*' => 'formules.gerer',
        'admin.prospection.envoyer' => 'prospection.envoyer',
        'admin.prospection.*' => 'prospection.gerer',
        'admin.formation.*' => 'site.formations',
        'adminSite.*' => 'site.services',
        'admin.colab.*' => 'collaborateurs.gerer',
        // admin.roles.* : super administrateur uniquement (absent de cette liste)
    ];

    /** @return array<string, array<string, array{0:string,1:string,2:string}>> permissions par groupe */
    public static function groupes(): array
    {
        $g = [];
        foreach (self::LISTE as $k => $p) {
            $g[$p[0]][$k] = $p;
        }
        return $g;
    }

    /** Permission requise par une route ; null = libre ; false = super administrateur uniquement. */
    public static function pourRoute(?string $nom): string|false|null
    {
        if (!$nom || in_array($nom, self::LIBRES, true)) {
            return null;
        }
        foreach (self::ROUTES as $motif => $perm) {
            if ($motif === $nom || (str_ends_with($motif, '*') && str_starts_with($nom, rtrim($motif, '*')))) {
                return $perm;
            }
        }
        return false;
    }

    /** Pages (routes) ouvertes par une permission, pour l'affichage « ce que donne exactement cette permission ». */
    public static function routesDe(string $perm): array
    {
        return array_keys(array_filter(self::ROUTES, fn ($p) => $p === $perm));
    }
}
