<?php

namespace App\Console\Commands;

use App\Mail\RelanceAbonnement;
use App\Services\Alertes\AlertMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Relance des inscrits qui ont créé une alerte sans s'abonner : un aperçu des offres ouvertes qui correspondent
 * à leurs critères (titre, autorité, clôture ; le détail reste réservé aux abonnés). Au plus RELANCES e-mails par
 * personne, espacés de ECARTS jours, seulement s'il y a des offres à montrer, entre 8 h et 20 h (heure du Bénin),
 * jamais après un abonnement ni après une désinscription.
 */
class RelancerInscrits extends Command
{
    protected $signature = 'relances:abonnement {--dry : affiche sans envoyer ni enregistrer} {--user= : un seul compte (id)}';
    protected $description = "Relance par e-mail les inscrits sans abonnement avec un aperçu des offres qui correspondent à leur alerte.";

    private const ECARTS = [1 => 0, 2 => 3, 3 => 7];   // relance n° => jours depuis la précédente
    private const DELAI_INSCRIPTION = 60;             // minutes après la création du compte
    private const APERCU = 3;

    public function handle(AlertMatcher $matcher): int
    {
        $heure = (int) now('Africa/Porto-Novo')->format('G');
        if (!$this->option('dry') && !$this->option('user') && ($heure < 8 || $heure >= 20)) {
            return self::SUCCESS;
        }

        $users = DB::table('users')->where('isActif', 1)->whereNull('relances_stop_at')->whereNotNull('email')
            ->where('created_at', '<=', now()->subMinutes(self::DELAI_INSCRIPTION))
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('alertes')->whereColumn('alertes.idUser', 'users.id')->where('alertes.stop', false))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('abonnements')->whereColumn('abonnements.idUser', 'users.id')
                ->where('abonnements.dateFin', '>=', now())->where(fn ($w) => $w->where('abonnements.stop', false)->orWhereNull('abonnements.stop')))
            ->when($this->option('user'), fn ($q, $id) => $q->where('id', $id))
            ->get(['id', 'email', 'nom', 'prenoms', 'nomSociete']);
        if ($users->isEmpty()) {
            return self::SUCCESS;
        }

        $offres = DB::table('offres')->join('autorites', 'autorites.id', '=', 'offres.ac_id')
            ->where('offres.isPub', 1)->where('offres.dateExpiration', '>=', now()->toDateString())
            ->orderByDesc('offres.id')->get(['offres.*', 'autorites.name as autName']);
        $marches = DB::table('offre_type')->whereIn('offre_id', $offres->pluck('id'))->get(['offre_id', 'type_id'])
            ->groupBy('offre_id')->map(fn ($g) => $g->pluck('type_id')->all());
        $prixMin = \App\Support\Tarifs::plans()->min('prix');

        $envoyes = 0;
        foreach ($users as $u) {
            $faites = DB::table('relances_abonnement')->where('user_id', $u->id)->orderByDesc('numero')->first();
            $numero = ($faites->numero ?? 0) + 1;
            if (!isset(self::ECARTS[$numero]) || ($faites && now()->lt(\Carbon\Carbon::parse($faites->sent_at)->addDays(self::ECARTS[$numero])))) {
                continue;
            }
            $alertes = DB::table('alertes')->where('idUser', $u->id)->where('stop', false)->get();
            $trouvees = $offres->filter(fn ($o) => $alertes->contains(fn ($a) => $matcher->matches($o, $marches[$o->id] ?? [], $a)))->values();
            if ($trouvees->isEmpty()) {
                continue;
            }
            // Aperçu : les clôtures les plus proches d'abord (ce qui presse le plus).
            $apercu = $trouvees->sortBy('dateExpiration')->take(self::APERCU)->values()->all();
            if ($this->option('dry')) {
                $this->line("{$u->email} : relance n° {$numero}, {$trouvees->count()} offre(s) — " . implode(' | ', array_map(fn ($o) => mb_strimwidth($o->titre, 0, 60, '…'), $apercu)));
                continue;
            }
            $sujet = null;
            try {
                $stop = URL::signedRoute('relances.stop', ['user' => $u->id]);
                $mail = new RelanceAbonnement($u, $apercu, $trouvees->count(), $numero, $prixMin ? (int) $prixMin : null, route('relances.abonner'), $stop);
                $sujet = 'Relance n° ' . $numero . ' : ' . rescue(fn () => $mail->envelope()->subject, '', false);
                Mail::mailer(config('mail.alertes_mailer', 'log'))->to($u->email)->send($mail);
                \App\Support\MailJournal::log($u, 'relance', $sujet, array_map(fn ($o) => $o->id, $apercu));
                DB::table('relances_abonnement')->insertOrIgnore(['user_id' => $u->id, 'numero' => $numero, 'nb_offres' => $trouvees->count(), 'sent_at' => now()]);
                $envoyes++;
            } catch (\Throwable $e) {
                Log::error('Relance abonnement non envoyée', ['user' => $u->id, 'erreur' => $e->getMessage()]);
                \App\Support\MailJournal::log($u, 'relance', $sujet, array_map(fn ($o) => $o->id, $apercu), $e);
            }
        }
        if (!$this->option('dry')) {
            $this->info("{$envoyes} relance(s) envoyée(s).");
        }
        return self::SUCCESS;
    }
}
