<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Paires d'entreprises aux noms proches que l'équipe a déclarées différentes : plus proposées comme doublons. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('prospects_distincts', function (Blueprint $t) {
            $t->foreignId('a_id');
            $t->foreignId('b_id');
            $t->timestamp('created_at')->nullable();
            $t->primary(['a_id', 'b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects_distincts');
    }
};
