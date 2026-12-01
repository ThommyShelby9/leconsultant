<?php

namespace App\Console\Commands;

use App\Mail\AlerteOffres;
use App\Services\Alertes\AlertMatcher;
use App\Support\MailJournal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Rattrapage des alertes (01/12/2026). L'envoi courant (alertes:envoyer) ne traite que les offres nouvellement publiées :
 * un client qui crée son alerte ou prend son abonnement après la publication d'une offre encore ouverte ne la recevait
 * jamais. Ici, pour chaque alerte active d'un abonné qui n'a pas encore été rattrapée depuis sa création, sa réactivation
 * ou le début de l'abonnement : un e-mail unique avec les offres OUVERTES qui correspondent et qu'il n'a pas reçues.
 */
class RattraperAlertes extends Command
{
    protected $signature = 'alertes:rattrapage {--dry : calcule sans envoyer ni marquer} {--user= : un seul client}';
    protected $description = "Envoie aux abonnés les offres encore ouvertes qui correspondent à une alerte nouvelle, réactivée ou à un abonnement récent.";

    public function handle(AlertMatcher $matcher): int
    {
        // Abonnement en cours et début de la dernière période (un nouvel abonnement relance le rattrapage).
        $abos = DB::table('abonnements')->where('dateFin', '>=', now())->where('dateDebut', '<=', now())
            ->where(fn ($w) => $w->where('stop', false)->orWhereNull('stop'))
            ->groupBy('idUser')->selectRaw('idUser, max(created_at) depuis')->pluck('depuis', 'idUser');
        if ($abos->isEmpty()) {
            return self::SUCCESS;
        }
        $alertes = DB::table('alertes')->where('stop', false)->whereIn('idUser', $abos->keys())
            ->when($this->option('user'), fn ($q, $id) => $q->where('idUser', $id))
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('users')->whereColumn('users.id', 'alertes.idUser')->where('users.isActif', 1))
            ->get()
            ->filter(fn ($a) => !$a->rattrapage_at || ($abos[$a->idUser] && $a->rattrapage_at < $abos[$a->idUser]));
        // Limite de formule : comme l'envoi courant, seules les N alertes actives les plus anciennes du client.
        $limites = DB::table('abonnements')->join('packs', 'packs.id', '=', 'abonnements.typePack')
            ->where('abonnements.dateFin', '>=', now())->where('abonnements.dateDebut', '<=', now())
            ->where(fn ($w) => $w->where('abonnements.stop', false)->orWhereNull('abonnements.stop'))
            ->groupBy('abonnements.idUser')->selectRaw('abonnements.idUser, max(case when packs.max_alertes is null then 1000000 else packs.max_alertes end) as m')
            ->pluck('m', 'idUser');
        $servies = DB::table('alertes')->where('stop', false)->whereIn('idUser', $alertes->pluck('idUser')->unique())->orderBy('id')->get(['id', 'idUser'])
            ->groupBy('idUser')->flatMap(fn ($g, $uid) => $g->take((int) ($limites[$uid] ?? 1000000))->pluck('id'))->flip();
        $alertes = $alertes->filter(fn ($a) => isset($servies[$a->id]));
        if ($alertes->isEmpty()) {
            return self::SUCCESS;
        }

        $offres = DB::table('offres')->join('autorites', 'autorites.id', '=', 'offres.ac_id')
            ->where('offres.isPub', 1)->whereNotNull('offres.alerted_at')->where('offres.dateExpiration', '>=', now()->toDateString())
            ->orderBy('offres.dateExpiration')->get(['offres.*', 'autorites.name as autName']);
        $marches = DB::table('offre_type')->whereIn('offre_id', $offres->pluck('id'))->get(['offre_id', 'type_id'])
            ->groupBy('offre_id')->map(fn ($g) => $g->pluck('type_id')->all());

        $envoyes = 0;
        foreach ($alertes->groupBy('idUser') as $userId => $list) {
            $deja = DB::table('alerte_envois')->where('user_id', $userId)->pluck('offre_id')->flip();
            $items = [];
            foreach ($offres as $o) {
                if (isset($deja[$o->id]) || isset($items[$o->id])) {
                    continue;
                }
                foreach ($list as $a) {
                    if ($matcher->matches($o, $marches[$o->id] ?? [], $a)) {
                        $items[$o->id] = ['offre' => $o, 'alerte' => $a->id];
                        break;
                    }
                }
            }
            $user = DB::table('users')->where('id', $userId)->first(['id', 'email', 'nom', 'prenoms', 'nomSociete']);
            if ($this->option('dry')) {
                $this->line(($user->email ?? $userId) . ' : ' . count($items) . ' offre(s) ouverte(s) à rattraper');
                continue;
            }
            if ($items && $user && $user->email) {
                $mail = new AlerteOffres($user, array_column($items, 'offre'));
                $sujet = rescue(fn () => $mail->envelope()->subject, null, false);
                try {
                    Mail::mailer(config('mail.alertes_mailer', 'log'))->to($user->email)->send($mail);
                    MailJournal::log($user, 'alerte', $sujet, array_keys($items));
                    $now = now();
                    DB::table('alerte_envois')->insertOrIgnore(array_map(fn ($id, $it) => ['user_id' => $userId, 'offre_id' => $id, 'alerte_id' => $it['alerte'], 'sent_at' => $now],
                        array_keys($items), $items));
                    $envoyes++;
                } catch (\Throwable $e) {
                    Log::error('Rattrapage d\'alerte non envoyé', ['user' => $userId, 'erreur' => $e->getMessage()]);
                    MailJournal::log($user, 'alerte', $sujet, array_keys($items), $e);
                    continue; // nouvel essai au prochain passage
                }
            }
            DB::table('alertes')->whereIn('id', $list->pluck('id'))->update(['rattrapage_at' => now()]);
        }
        $this->info("{$alertes->count()} alerte(s) rattrapée(s), {$envoyes} e-mail(s) envoyé(s).");
        return self::SUCCESS;
    }
}
