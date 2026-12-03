<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clics sur le bouton « Créer mon alerte » des e-mails de prospection (03/12/2026) : chaque passage est noté, et
 * classé réel (une personne, dans un navigateur) ou automatique (antivirus, analyse de lien, aperçu, robot).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('prospect_clics', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prospect_id')->index();
            $t->boolean('reel');
            $t->string('motif', 80)->nullable();          // pourquoi le clic est jugé automatique
            $t->string('appareil', 120)->nullable();      // navigateur et système, lisibles
            $t->string('user_agent', 500)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::table('prospects', function (Blueprint $t) {
            $t->unsignedInteger('clics_reels')->default(0)->after('clic_le');
        });
    }

    public function down(): void
    {
        Schema::table('prospects', fn (Blueprint $t) => $t->dropColumn('clics_reels'));
        Schema::dropIfExists('prospect_clics');
    }
};
