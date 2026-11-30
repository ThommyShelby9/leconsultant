<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Relances des inscrits sans abonnement (aperçu des offres qui correspondent à leur alerte) et désinscription. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('relances_abonnement')) {
            Schema::create('relances_abonnement', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->index();
                $t->unsignedTinyInteger('numero');
                $t->unsignedInteger('nb_offres');
                $t->timestamp('sent_at');
                $t->unique(['user_id', 'numero']);
            });
        }
        if (!Schema::hasColumn('users', 'relances_stop_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->timestamp('relances_stop_at')->nullable());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('relances_abonnement');
        if (Schema::hasColumn('users', 'relances_stop_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('relances_stop_at'));
        }
    }
};
