<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Journal des e-mails envoyés aux clients (01/12/2026) : alertes d'offres et relances d'abonnement, réussis ou en échec.
 * Rattrapage : un e-mail d'alerte par client et par heure d'envoi (alerte_envois), une ligne par relance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_journal', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('type', 20);                 // alerte | relance
            $t->string('email', 190);
            $t->string('sujet', 255)->nullable();
            $t->unsignedInteger('nb_offres')->default(0);
            $t->json('offre_ids')->nullable();
            $t->string('statut', 10)->default('envoye'); // envoye | echec
            $t->string('erreur', 500)->nullable();
            $t->timestamp('sent_at')->index();
        });

        $now = now();
        $groupes = DB::table('alerte_envois')->join('users', 'users.id', '=', 'alerte_envois.user_id')
            ->groupBy('alerte_envois.user_id', 'alerte_envois.sent_at', 'users.email')
            ->selectRaw('alerte_envois.user_id, alerte_envois.sent_at, users.email, count(*) n, group_concat(alerte_envois.offre_id) ids')->get();
        foreach ($groupes as $g) {
            $ids = array_map('intval', explode(',', (string) $g->ids));
            $titre = $g->n == 1 ? DB::table('offres')->where('id', $ids[0])->value('titre') : null;
            DB::table('mail_journal')->insert([
                'user_id' => $g->user_id, 'type' => 'alerte', 'email' => $g->email, 'nb_offres' => $g->n, 'offre_ids' => json_encode($ids),
                'sujet' => $g->n > 1 ? "{$g->n} nouveaux appels d'offres pour vous" : 'Nouvel appel d\'offres : ' . mb_strimwidth((string) $titre, 0, 70, '…'),
                'statut' => 'envoye', 'sent_at' => $g->sent_at,
            ]);
        }
        foreach (DB::table('relances_abonnement')->join('users', 'users.id', '=', 'relances_abonnement.user_id')
                     ->get(['relances_abonnement.*', 'users.email']) as $r) {
            DB::table('mail_journal')->insert([
                'user_id' => $r->user_id, 'type' => 'relance', 'email' => $r->email, 'nb_offres' => $r->nb_offres,
                'sujet' => 'Relance n° ' . $r->numero . ' : ' . ($r->nb_offres > 1 ? "{$r->nb_offres} appels d'offres correspondent à votre alerte" : "Un appel d'offres correspond à votre alerte"),
                'statut' => 'envoye', 'sent_at' => $r->sent_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_journal');
    }
};
