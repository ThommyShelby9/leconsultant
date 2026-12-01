<?php

namespace App\Console\Commands;

use App\Mail\AlerteOffres;
use App\Services\Alertes\AlertMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi des alertes (chaque minute). Une offre est traitée une fois publiée et stable : jamais pendant sa
 * publication (aucune modification depuis DELAI minutes, demande du client). Seuls les clients abonnés et dont
 * l'alerte n'est pas en pause reçoivent un e-mail, un seul par client avec toutes ses offres, et jamais deux fois
 * la même offre (alerte_envois).
 */
class EnvoyerAlertes extends Command
{
    protected $signature = 'alertes:envoyer {--dry : calcule sans envoyer ni marquer}';
    protected $description = 'Envoie par e-mail les nouvelles offres qui correspondent aux alertes des abonnés.';

    private const DELAI = 2;      // minutes sans modification avant envoi
    private const LOT = 200;      // offres traitées par passage

    public function handle(AlertMatcher $matcher): int
    {
        $offres = DB::table('offres')
            ->join('autorites', 'autorites.id', '=', 'offres.ac_id')
            ->where('offres.isPub', 1)->whereNull('offres.alerted_at')
            ->where('offres.updated_at', '<=', now()->subMinutes(self::DELAI))
            ->orderBy('offres.id')->limit(self::LOT)
            ->get(['offres.*', 'autorites.name as autName']);
        if ($offres->isEmpty()) {
            return self::SUCCESS;
        }

        // Offres déjà closes : marquées sans envoi.
        [$ouvertes, $closes] = $offres->partition(fn ($o) => $o->dateExpiration >= now()->toDateString());
        $marches = DB::table('offre_type')->whereIn('offre_id', $ouvertes->pluck('id'))->get(['offre_id', 'type_id'])
            ->groupBy('offre_id')->map(fn ($g) => $g->pluck('type_id')->all());

        // Alertes actives des clients abonnés (abonnement non arrêté, date de fin non dépassée).
        $alertes = DB::table('alertes')->where('alertes.stop', false)
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('users')->whereColumn('users.id', 'alertes.idUser')->where('users.isActif', 1))
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('abonnements')->whereColumn('abonnements.idUser', 'alertes.idUser')
                ->where('abonnements.dateFin', '>=', now())->where(fn ($w) => $w->where('abonnements.stop', false)->orWhereNull('abonnements.stop')))
            ->get();

        // Limite de formule : un client Normal n'est servi que pour ses N alertes actives les plus anciennes.
        $limites = DB::table('abonnements')->join('packs', 'packs.id', '=', 'abonnements.typePack')
            ->where('abonnements.dateFin', '>=', now())->where('abonnements.dateDebut', '<=', now())
            ->where(fn ($w) => $w->where('abonnements.stop', false)->orWhereNull('abonnements.stop'))
            ->groupBy('abonnements.idUser')->selectRaw('abonnements.idUser, max(case when packs.max_alertes is null then 1000000 else packs.max_alertes end) as m')
            ->pluck('m', 'idUser');
        $alertes = $alertes->sortBy('id')->groupBy('idUser')->flatMap(fn ($g, $uid) => $g->take((int) ($limites[$uid] ?? 1000000)))->values();

        $parClient = [];
        foreach ($ouvertes as $o) {
            foreach ($alertes as $a) {
                if (!isset($parClient[$a->idUser][$o->id]) && $matcher->matches($o, $marches[$o->id] ?? [], $a)) {
                    $parClient[$a->idUser][$o->id] = ['offre' => $o, 'alerte' => $a->id];
                }
            }
        }

        $envoyes = 0;
        foreach ($parClient as $userId => $items) {
            $deja = DB::table('alerte_envois')->where('user_id', $userId)->whereIn('offre_id', array_keys($items))->pluck('offre_id')->all();
            $items = array_diff_key($items, array_flip($deja));
            $user = DB::table('users')->where('id', $userId)->first(['id', 'email', 'nom', 'prenoms', 'nomSociete']);
            if (!$items || !$user || !$user->email) {
                continue;
            }
            if ($this->option('dry')) {
                $this->line("{$user->email} : " . count($items) . ' offre(s)');
                continue;
            }
            $mail = new AlerteOffres($user, array_column($items, 'offre'));
            $sujet = rescue(fn () => $mail->envelope()->subject, null, false);
            try {
                Mail::mailer(config('mail.alertes_mailer', 'log'))->to($user->email)->send($mail);
                \App\Support\MailJournal::log($user, 'alerte', $sujet, array_keys($items));
                $now = now();
                DB::table('alerte_envois')->insertOrIgnore(array_map(fn ($id, $it) => ['user_id' => $userId, 'offre_id' => $id, 'alerte_id' => $it['alerte'], 'sent_at' => $now],
                    array_keys($items), $items));
                $envoyes++;
            } catch (\Throwable $e) {
                Log::error('Alerte non envoyée', ['user' => $userId, 'erreur' => $e->getMessage()]);
                \App\Support\MailJournal::log($user, 'alerte', $sujet, array_keys($items), $e);
            }
        }

        if (!$this->option('dry')) {
            DB::table('offres')->whereIn('id', $offres->pluck('id'))->update(['alerted_at' => now()]);
        }
        $this->info("{$offres->count()} offre(s) traitée(s) ({$closes->count()} close(s)), {$envoyes} e-mail(s) envoyé(s).");
        return self::SUCCESS;
    }
}
