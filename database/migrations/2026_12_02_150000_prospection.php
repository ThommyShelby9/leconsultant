<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prospection des entreprises des marchés publics (02/12/2026) : liste des titulaires et attributaires publiés sur le
 * portail des marchés publics, ou entreprises saisies par l'équipe ; l'équipe renseigne l'e-mail et le téléphone et
 * envoie l'e-mail de présentation depuis l'administration (désinscription respectée pour toujours).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('prospects', function (Blueprint $t) {
            $t->id();
            $t->string('raison_sociale', 255);
            $t->string('origine', 10)->default('portail');      // portail (liste recueillie) | equipe (saisie à la main)
            $t->string('cle', 191)->unique();                   // raison sociale normalisée (dédoublonnage)
            $t->string('nature', 30)->nullable();              // travaux | fournitures | services | prestations intellectuelles
            $t->unsignedInteger('nb_marches')->default(0);
            $t->string('dernier_objet', 500)->nullable();
            $t->string('derniere_autorite', 255)->nullable();
            $t->date('dernier_marche_le')->nullable();
            $t->string('email', 190)->nullable()->index();
            $t->string('telephone', 60)->nullable();
            $t->string('statut', 15)->default('nouveau');      // nouveau (sans e-mail) | pret | envoye | inscrit | desinscrit | rejete
            $t->string('token', 40)->unique();
            $t->timestamp('premier_envoi_le')->nullable();
            $t->timestamp('relance_le')->nullable();
            $t->timestamp('clic_le')->nullable();
            $t->foreignId('user_id')->nullable();              // compte créé ensuite (conversion)
            $t->string('note', 500)->nullable();
            $t->timestamps();
            $t->index('statut');
        });
        Schema::create('prospect_marches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prospect_id')->index();
            $t->string('source', 20);                          // attribution | titulaire
            $t->string('reference', 100);
            $t->string('objet', 500)->nullable();
            $t->string('autorite', 255)->nullable();
            $t->date('date_marche')->nullable();
            $t->string('url', 500)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->unique(['prospect_id', 'source', 'reference']);
        });
        Schema::create('prospect_envois', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prospect_id')->index();
            $t->string('type', 10);                            // premier | relance
            $t->string('email', 190);
            $t->string('sujet', 255)->nullable();
            $t->string('statut', 10)->default('envoye');      // envoye | echec
            $t->string('erreur', 500)->nullable();
            $t->timestamp('sent_at')->index();
        });
        Schema::create('prospects_desinscrits', function (Blueprint $t) {
            $t->string('email', 190)->primary();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects_desinscrits');
        Schema::dropIfExists('prospect_envois');
        Schema::dropIfExists('prospect_marches');
        Schema::dropIfExists('prospects');
    }
};
