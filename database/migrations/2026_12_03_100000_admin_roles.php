<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôles et permissions de l'administration (03/12/2026), sur le modèle de WhatsPAY. Les trois anciens rôles fixes
 * deviennent des rôles modifiables, avec exactement les mêmes accès qu'avant ; l'ancien « Tous les droits » devient
 * super administrateur.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_roles', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 80)->unique();
            $t->string('description', 255)->nullable();
            $t->json('permissions');
            $t->timestamps();
        });
        Schema::table('administrateurs', function (Blueprint $t) {
            $t->foreignId('admin_role_id')->nullable()->after('role');
            $t->boolean('is_super')->default(false)->after('admin_role_id');
        });
        $now = now();
        $roles = [
            2 => ['Rédacteur', 'Appels d\'offres, offres collectées et référentiels.',
                ['offres.voir', 'offres.publier', 'offres.supprimer', 'collecte.relire', 'collecte.sources', 'referentiels.gerer']],
            3 => ['Gestion du site', 'Formations et services du site.', ['site.formations', 'site.services']],
        ];
        foreach ($roles as $ancien => [$nom, $desc, $perms]) {
            $id = DB::table('admin_roles')->insertGetId(['nom' => $nom, 'description' => $desc, 'permissions' => json_encode($perms), 'created_at' => $now, 'updated_at' => $now]);
            DB::table('administrateurs')->where('role', $ancien)->update(['admin_role_id' => $id]);
        }
        DB::table('administrateurs')->where('role', 1)->update(['is_super' => true]);
    }

    public function down(): void
    {
        Schema::table('administrateurs', function (Blueprint $t) {
            $t->dropColumn(['admin_role_id', 'is_super']);
        });
        Schema::dropIfExists('admin_roles');
    }
};
