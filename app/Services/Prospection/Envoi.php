<?php

namespace App\Services\Prospection;

use App\Mail\ProspectionMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi des e-mails de prospection : au plus « par_jour » par jour (relances comprises), une relance au plus
 * « relance_jours » après le premier e-mail s'il n'y a eu ni clic ni inscription, jamais à une adresse désinscrite
 * ni à un client existant.
 */
class Envoi
{
    /** Prospects devenus clients (même adresse e-mail qu'un compte). */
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

    /** @return array{envoyes:int, echecs:int, details:string[]} */
    public function lancer(int $max, bool $dry = false): array
    {
        $st = ['envoyes' => 0, 'echecs' => 0, 'details' => []];
        $max = min($max, max(0, (int) config('prospection.par_jour') - $this->envoyesAujourdhui()));
        if ($max <= 0) {
            return $st;
        }
        $exclus = fn ($q) => $q->whereNotNull('prospects.email')
            ->whereNotExists(fn ($e) => $e->selectRaw('1')->from('prospects_desinscrits')->whereColumn('prospects_desinscrits.email', 'prospects.email'))
            ->whereNotExists(fn ($e) => $e->selectRaw('1')->from('users')->whereColumn('users.email', 'prospects.email'));
        $relances = $exclus(DB::table('prospects'))->where('statut', 'envoye')->whereNull('relance_le')->whereNull('clic_le')
            ->where('premier_envoi_le', '<=', now()->subDays((int) config('prospection.relance_jours')))->orderBy('premier_envoi_le')->limit($max)->get();
        $nouveaux = $exclus(DB::table('prospects'))->where('statut', 'valide')->orderByDesc('dernier_marche_le')->limit(max(0, $max - $relances->count()))->get();

        $offres = DB::table('offres')->join('autorites', 'autorites.id', '=', 'offres.ac_id')->where('offres.isPub', 1)
            ->where('offres.dateExpiration', '>=', now()->toDateString())->orderBy('offres.dateExpiration')->get(['offres.titre', 'offres.dateExpiration', 'autorites.name as autName']);
        $apercu = $offres->take(3)->values()->all();

        foreach ([[$relances, true], [$nouveaux, false]] as [$liste, $relance]) {
            foreach ($liste as $p) {
                $mail = new ProspectionMail($p, $apercu, $offres->count(), $relance, route('prospection.clic', $p->token), route('prospection.stop', $p->token));
                $sujet = rescue(fn () => $mail->envelope()->subject, null, false);
                if ($dry) {
                    $st['details'][] = ($relance ? 'relance' : 'premier') . " → {$p->email} ({$p->raison_sociale}) : {$sujet}";
                    continue;
                }
                try {
                    Mail::mailer(config('mail.alertes_mailer', 'log'))->to($p->email)->send($mail);
                    DB::table('prospect_envois')->insert(['prospect_id' => $p->id, 'type' => $relance ? 'relance' : 'premier', 'email' => $p->email,
                        'sujet' => $sujet, 'statut' => 'envoye', 'sent_at' => now()]);
                    DB::table('prospects')->where('id', $p->id)->update($relance ? ['relance_le' => now(), 'updated_at' => now()]
                        : ['statut' => 'envoye', 'premier_envoi_le' => now(), 'updated_at' => now()]);
                    $st['envoyes']++;
                } catch (\Throwable $e) {
                    Log::warning('Prospection : e-mail non envoyé', ['prospect' => $p->id, 'erreur' => $e->getMessage()]);
                    DB::table('prospect_envois')->insert(['prospect_id' => $p->id, 'type' => $relance ? 'relance' : 'premier', 'email' => $p->email,
                        'sujet' => $sujet, 'statut' => 'echec', 'erreur' => mb_substr($e->getMessage(), 0, 500), 'sent_at' => now()]);
                    $st['echecs']++;
                    // Deux échecs : l'adresse est écartée (plus de nouvel essai).
                    if (DB::table('prospect_envois')->where('prospect_id', $p->id)->where('statut', 'echec')->count() >= 2) {
                        DB::table('prospects')->where('id', $p->id)->update(['statut' => 'rejete', 'note' => 'Adresse écartée : deux envois en échec.', 'updated_at' => now()]);
                    }
                }
            }
        }
        return $st;
    }
}
