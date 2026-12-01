<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rattrapage des alertes (01/12/2026) : l'envoi ne traite que les offres nouvellement publiées ; une alerte créée (ou un
 * abonnement pris) après la publication d'une offre encore ouverte ne la recevait jamais. rattrapage_at = dernier
 * rattrapage fait ; vide → à faire (alerte nouvelle, réactivée, ou abonnement pris depuis).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alertes', fn (Blueprint $t) => $t->timestamp('rattrapage_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('alertes', fn (Blueprint $t) => $t->dropColumn('rattrapage_at'));
    }
};
