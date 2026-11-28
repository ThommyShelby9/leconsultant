<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Refonte (novembre 2026) : plusieurs alertes par client, créées avant le paiement (abonnement_id facultatif). */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('alertes', function (Blueprint $t) {
            $t->string('abonnement_id')->nullable()->change();
            $t->index('idUser');
        });
    }

    public function down(): void
    {
        Schema::table('alertes', function (Blueprint $t) {
            $t->dropIndex(['idUser']);
        });
    }
};
