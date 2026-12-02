<?php

namespace App\Services\Prospection;

use App\Mail\ProspectionMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi de l'e-mail de présentation à une entreprise, déclenché par l'équipe depuis l'administration. Jamais à une
 * adresse désinscrite ni à un client existant ; plafond quotidien (réputation du domaine d'envoi).
 */
class Envoi
{
    /** Entreprises devenues clientes (même adresse e-mail qu'un compte). */
    public function conversions(): int
    {
        $n = 0;
        foreach (DB::table('prospects')->join('users', 'users.email', '=', 'prospects.email')->whereNotNull('prospects.email')
                     ->where('prospects.statut', '!=', 'inscrit')->get(['prospects.id', 'users.id as uid']) as $r) {
            $n += DB::table('prospects')->where('id', $r->id)->update(['statut' => 'inscrit', 'user_id' => $r->uid, 'updated_at' => now()]);
        }
        return $n;
    }

    public function envoyesAujourdhui(): int
    {
        return DB::table('prospect_envois')->where('statut', 'envoye')->where('sent_at', '>=', now('Africa/Porto-Novo')->startOfDay()->utc())->count();
    }

    /** Envoie l'e-mail (présentation, ou rappel s'il a déjà été envoyé). @return array{0:bool,1:string} */
    public function envoyer(object $p): array
    {
        if (!$p->email) {
            return [false, "Renseignez d'abord l'e-mail de l'entreprise."];
        }
        if (DB::table('prospects_desinscrits')->where('email', $p->email)->exists() || $p->statut === 'desinscrit') {
            return [false, "Cette adresse s'est désinscrite : elle ne peut plus recevoir de message."];
        }
        if (DB::table('users')->where('email', $p->email)->exists()) {
            $this->conversions();
            return [false, 'Cette adresse est déjà celle d\'un client du Consultant.'];
        }
        $max = (int) config('prospection.par_jour');
        if ($this->envoyesAujourdhui() >= $max) {
            return [false, "Limite de {$max} e-mails de prospection par jour atteinte : réessayez demain."];
        }
        $relance = (bool) $p->premier_envoi_le;
        $offres = DB::table('offres')->join('autorites', 'autorites.id', '=', 'offres.ac_id')->where('offres.isPub', 1)
            ->where('offres.dateExpiration', '>=', now()->toDateString())->orderBy('offres.dateExpiration')->get(['offres.titre', 'offres.dateExpiration', 'autorites.name as autName']);
        $mail = new ProspectionMail($p, $offres->take(3)->values()->all(), $offres->count(), $relance, route('prospection.clic', $p->token), route('prospection.stop', $p->token));
        $sujet = rescue(fn () => $mail->envelope()->subject, null, false);
        try {
            Mail::mailer(config('mail.alertes_mailer', 'log'))->to($p->email)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Prospection : e-mail non envoyé', ['prospect' => $p->id, 'erreur' => $e->getMessage()]);
            DB::table('prospect_envois')->insert(['prospect_id' => $p->id, 'type' => $relance ? 'relance' : 'premier', 'email' => $p->email,
                'sujet' => $sujet, 'statut' => 'echec', 'erreur' => mb_substr($e->getMessage(), 0, 500), 'sent_at' => now()]);
            return [false, "L'e-mail n'a pas pu partir : " . mb_substr($e->getMessage(), 0, 200)];
        }
        DB::table('prospect_envois')->insert(['prospect_id' => $p->id, 'type' => $relance ? 'relance' : 'premier', 'email' => $p->email,
            'sujet' => $sujet, 'statut' => 'envoye', 'sent_at' => now()]);
        DB::table('prospects')->where('id', $p->id)->update(($relance ? ['relance_le' => now()] : ['premier_envoi_le' => now()]) + ['statut' => 'envoye', 'updated_at' => now()]);
        return [true, ($relance ? 'Rappel' : 'E-mail de présentation') . " envoyé à {$p->email}."];
    }
}
