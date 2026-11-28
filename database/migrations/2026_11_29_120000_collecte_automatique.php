<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Collecte automatique des appels d'offres (demande du client, novembre 2026) : sources à surveiller, offres
 * proposées en attente d'approbation humaine, consommation de l'IA (Claude, clé dédiée au Consultant).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('collecte_sources', function (Blueprint $t) {
            $t->id();
            $t->string('nom');
            $t->string('url', 500);
            $t->string('type', 20)->default('html');       // html | rss | pdf | api_mpbj | journal
            $t->string('methode', 20)->default('parseur'); // parseur (OCR, par défaut) | mixte | ia
            $t->string('selecteur', 255)->nullable();      // sélecteur CSS des liens d'avis (facultatif)
            $t->string('motif_lien', 255)->nullable();     // filtre sur l'adresse des liens (facultatif)
            $t->boolean('actif')->default(true);
            $t->timestamp('dernier_passage')->nullable();
            $t->unsignedInteger('derniers_trouves')->default(0);
            $t->text('derniere_erreur')->nullable();
            $t->timestamps();
        });
        Schema::create('offres_proposees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->nullable();
            $t->string('url', 500)->nullable();
            $t->string('empreinte', 64)->unique();          // évite les doublons d'une collecte à l'autre
            $t->string('titre', 500);
            $t->json('donnees');                            // champs extraits (référentiel MarchesPublics)
            $t->mediumText('texte')->nullable();            // texte de l'avis (pour la relecture)
            $t->string('fichier', 255)->nullable();         // PDF de l'avis téléchargé (stockage privé)
            $t->string('methode', 20);                      // parseur | ia
            $t->unsignedTinyInteger('confiance')->default(0); // 0-100
            $t->string('statut', 20)->default('en_attente'); // en_attente | approuvee | rejetee | doublon
            $t->foreignId('offre_id')->nullable();
            $t->foreignId('revue_par')->nullable();
            $t->timestamp('revue_le')->nullable();
            $t->string('motif_rejet', 255)->nullable();
            $t->timestamps();
            $t->index(['statut', 'created_at']);
        });
        Schema::create('ia_usages', function (Blueprint $t) {
            $t->id();
            $t->string('usage', 40);
            $t->string('modele', 80);
            $t->unsignedInteger('jetons_entree')->default(0);
            $t->unsignedInteger('jetons_sortie')->default(0);
            $t->boolean('succes')->default(true);
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ia_usages');
        Schema::dropIfExists('offres_proposees');
        Schema::dropIfExists('collecte_sources');
    }
};
