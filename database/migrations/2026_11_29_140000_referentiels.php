<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Référentiels : autorités contractantes synchronisées avec le portail national des marchés publics (identifiant du
 * portail, commune de rattachement), catégories d'autorités repérées par leur code (ADMPUB, SE, CT…).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('autorites', function (Blueprint $t) {
            $t->unsignedBigInteger('portail_id')->nullable()->unique()->after('id');
            $t->foreignId('localite_id')->nullable()->after('localisation');
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->string('code', 20)->nullable()->unique()->after('abreviation');
            $t->unsignedSmallInteger('ordre')->default(0)->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('autorites', fn (Blueprint $t) => $t->dropColumn(['portail_id', 'localite_id']));
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn(['code', 'ordre']));
    }
};
