<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Offres structurées selon le code des marchés publics (loi 2020-26, art. 29 et 48 : mentions de l'avis) et alertes
 * plus précises (nature, procédure, portée, financement, montant, marchés réservés aux MPME).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('offres', function (Blueprint $t) {
            $t->string('nature', 20)->nullable();            // MarchesPublics::NATURES
            $t->string('procedure', 20)->nullable();         // MarchesPublics::PROCEDURES
            $t->string('portee', 20)->nullable();            // national | international
            $t->string('financement_type', 20)->nullable();  // national | exterieur | mixte
            $t->string('financement', 255)->nullable();      // source de financement telle que publiée
            $t->unsignedBigInteger('montant_estime')->nullable();
            $t->string('caution', 255)->nullable();          // garantie de soumission
            $t->unsignedInteger('prix_dossier')->nullable(); // prix d'acquisition du dossier
            $t->unsignedInteger('nb_lots')->nullable();
            $t->text('lots')->nullable();                    // un lot par ligne
            $t->unsignedInteger('validite_offres')->nullable(); // jours
            $t->string('heure_limite', 5)->nullable();       // heure limite de dépôt
            $t->text('lieu_consultation')->nullable();       // où consulter / retirer le dossier
            $t->boolean('reserve_mpme')->default(false);     // mesures réservées aux MPME
            $t->string('source_url', 500)->nullable();       // avis d'origine
            $t->index(['nature', 'procedure']);
        });
        Schema::table('alertes', function (Blueprint $t) {
            $t->text('natures')->nullable();
            $t->text('procedures')->nullable();
            $t->text('portees')->nullable();
            $t->text('financements')->nullable();
            $t->unsignedBigInteger('montant_min')->nullable();
            $t->boolean('mpme_seulement')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('alertes', fn (Blueprint $t) => $t->dropColumn(['natures', 'procedures', 'portees', 'financements', 'montant_min', 'mpme_seulement']));
        Schema::table('offres', function (Blueprint $t) {
            $t->dropIndex(['nature', 'procedure']);
            $t->dropColumn(['nature', 'procedure', 'portee', 'financement_type', 'financement', 'montant_estime', 'caution', 'prix_dossier',
                'nb_lots', 'lots', 'validite_offres', 'heure_limite', 'lieu_consultation', 'reserve_mpme', 'source_url']);
        });
    }
};
