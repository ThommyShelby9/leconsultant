<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Suivi des e-mails de prospection par Brevo (03/12/2026) : remis, ouvert, cliqué, rejeté, spam. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('prospect_envois', function (Blueprint $t) {
            $t->timestamp('delivre_le')->nullable();
            $t->timestamp('ouvert_le')->nullable();
            $t->unsignedInteger('ouvertures')->default(0);
            $t->timestamp('clic_le')->nullable();
            $t->string('rejet', 30)->nullable();      // hardBounces | softBounces | blocked | invalid | error
            $t->timestamp('spam_le')->nullable();
            $t->timestamp('suivi_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prospect_envois', function (Blueprint $t) {
            $t->dropColumn(['delivre_le', 'ouvert_le', 'ouvertures', 'clic_le', 'rejet', 'spam_le', 'suivi_le']);
        });
    }
};
