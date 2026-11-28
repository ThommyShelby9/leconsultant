<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tarifs décidés par le client (novembre 2026) :
 *  - formule Normal : 3 999 F / mois, 3 alertes ; formule Illimité : 5 999 F / mois, alertes illimitées ;
 *  - durées : 1 mois, 3 mois (-10 %), 6 mois (-20 %), 12 mois (-30 %), réglables dans l'administration ;
 *  - passage de Normal à Illimité en cours d'abonnement : seule la différence est payée.
 * packs.prix devient un prix mensuel ; la durée est choisie à l'achat (pack_durees).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('packs', function (Blueprint $t) {
            $t->unsignedInteger('max_alertes')->nullable()->after('prix'); // null = illimité
            $t->unsignedInteger('ordre')->default(0);
        });
        Schema::create('pack_durees', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('mois')->unique();
            $t->unsignedInteger('remise')->default(0); // pourcentage
            $t->boolean('actif')->default(true);
            $t->timestamps();
        });
        Schema::table('abonnements', function (Blueprint $t) {
            $t->unsignedInteger('mois')->nullable();
            $t->unsignedInteger('montant')->nullable();
        });

        $now = now();
        foreach ([[1, 0], [3, 10], [6, 20], [12, 30]] as [$m, $r]) {
            DB::table('pack_durees')->insert(['mois' => $m, 'remise' => $r, 'actif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        // Formules : la première existante devient « Normal » (abonnements existants conservés), puis « Illimité ».
        $first = DB::table('packs')->orderBy('id')->value('id');
        $normal = ['titre' => 'Normal', 'payant' => true, 'prix' => 3999, 'max_alertes' => 3, 'nombre' => 1, 'modalite' => 'Mois', 'ordre' => 1, 'updated_at' => $now];
        $first ? DB::table('packs')->where('id', $first)->update($normal) : DB::table('packs')->insert($normal + ['created_at' => $now]);
        DB::table('packs')->where('id', '!=', $first ?? 0)->update(['payant' => false]); // anciennes formules retirées de la vente
        DB::table('packs')->insert(['titre' => 'Illimité', 'payant' => true, 'prix' => 5999, 'max_alertes' => null, 'nombre' => 1, 'modalite' => 'Mois', 'ordre' => 2, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function down(): void
    {
        Schema::table('abonnements', fn (Blueprint $t) => $t->dropColumn(['mois', 'montant']));
        Schema::dropIfExists('pack_durees');
        Schema::table('packs', fn (Blueprint $t) => $t->dropColumn(['max_alertes', 'ordre']));
    }
};
