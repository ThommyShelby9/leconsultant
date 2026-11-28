<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte, lot C (novembre 2026) : offres structurées (zone, source) et alertes à critères détaillés
 * (mots-clés, zones, sources), envois tracés pour ne jamais envoyer deux fois la même offre à un client.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('localites', function (Blueprint $t) {
            $t->id();
            $t->string('nom');
            $t->string('type', 20)->default('departement'); // departement | commune
            $t->foreignId('parent_id')->nullable();
            $t->unsignedInteger('ordre')->default(0);
            $t->boolean('actif')->default(true);
            $t->timestamps();
        });
        $now = now();
        foreach (['Alibori', 'Atacora', 'Atlantique', 'Borgou', 'Collines', 'Couffo', 'Donga', 'Littoral', 'Mono', 'Ouémé', 'Plateau', 'Zou'] as $i => $d) {
            DB::table('localites')->insert(['nom' => $d, 'type' => 'departement', 'ordre' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }
        // Sources affichées par le client : référentiel « source » dans types.
        foreach (['Journal officiel', 'La Nation', 'ARMP', 'PRMP'] as $s) {
            if (!DB::table('types')->where('useFor', 'source')->where('title', $s)->exists()) {
                DB::table('types')->insert(['title' => $s, 'useFor' => 'source', 'isDel' => 0, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        Schema::table('offres', function (Blueprint $t) {
            $t->foreignId('localite_id')->nullable()->after('ac_id');
            $t->foreignId('source_id')->nullable()->after('localite_id');
            $t->timestamp('alerted_at')->nullable();
            $t->index(['isPub', 'alerted_at']);
        });
        // Offres déjà en base : considérées comme déjà traitées (pas d'envoi massif au premier passage).
        DB::table('offres')->update(['alerted_at' => $now]);

        Schema::table('alertes', function (Blueprint $t) {
            $t->string('mots_cles', 255)->nullable();
            $t->text('localites')->nullable();
            $t->text('sources')->nullable();
        });

        Schema::create('alerte_envois', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id');
            $t->foreignId('offre_id');
            $t->foreignId('alerte_id')->nullable();
            $t->timestamp('sent_at');
            $t->unique(['user_id', 'offre_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerte_envois');
        Schema::table('alertes', fn (Blueprint $t) => $t->dropColumn(['mots_cles', 'localites', 'sources']));
        Schema::table('offres', function (Blueprint $t) {
            $t->dropIndex(['isPub', 'alerted_at']);
            $t->dropColumn(['localite_id', 'source_id', 'alerted_at']);
        });
        DB::table('types')->where('useFor', 'source')->delete();
        Schema::dropIfExists('localites');
    }
};
