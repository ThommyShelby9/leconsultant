<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Journal des e-mails envoyés aux clients (alertes, relances), consultable dans l'admin. N'interrompt jamais un envoi. */
class MailJournal
{
    public static function log(object $user, string $type, ?string $sujet, array $offreIds, ?\Throwable $erreur = null): void
    {
        try {
            DB::table('mail_journal')->insert([
                'user_id' => $user->id, 'type' => $type, 'email' => (string) $user->email, 'sujet' => $sujet ? mb_substr($sujet, 0, 255) : null,
                'nb_offres' => count($offreIds), 'offre_ids' => json_encode(array_values(array_map('intval', $offreIds))),
                'statut' => $erreur ? 'echec' : 'envoye', 'erreur' => $erreur ? mb_substr($erreur->getMessage(), 0, 500) : null, 'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Journal des e-mails : écriture impossible — ' . $e->getMessage());
        }
    }
}
