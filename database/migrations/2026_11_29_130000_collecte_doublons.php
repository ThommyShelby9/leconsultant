<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Contrôle des doublons des offres collectées : offre ou proposition jugée identique, avec le score de ressemblance. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('offres_proposees', function (Blueprint $t) {
            $t->foreignId('doublon_offre_id')->nullable()->after('offre_id');
            $t->foreignId('doublon_proposee_id')->nullable()->after('doublon_offre_id');
            $t->unsignedTinyInteger('doublon_score')->nullable()->after('doublon_proposee_id');
            $t->string('doublon_motif', 255)->nullable()->after('doublon_score');
        });
    }

    public function down(): void
    {
        Schema::table('offres_proposees', function (Blueprint $t) {
            $t->dropColumn(['doublon_offre_id', 'doublon_proposee_id', 'doublon_score', 'doublon_motif']);
        });
    }
};
