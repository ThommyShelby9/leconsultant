<?php

namespace App\Services\Prospection;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Suivi des e-mails de prospection (03/12/2026) : événements Brevo de chaque envoi (remis, ouvert, cliqué, rejeté,
 * spam, désinscrit). L'ouverture est indicative : certaines messageries chargent les images d'office (ouverture
 * comptée sans lecture) ou les bloquent (lecture non comptée). Le clic, lui, est fiable.
 */
class Suivi
{
    private const REJETS = ['hardBounces', 'softBounces', 'blocked', 'invalid', 'error', 'deferred'];

    /** @return array{suivis:int, erreurs:int} */
    public function actualiser(int $jours = 30): array
    {
        $st = ['suivis' => 0, 'erreurs' => 0];
        $cle = (string) config('services.brevo.key');
        if ($cle === '') {
            return $st;
        }
        $envois = DB::table('prospect_envois')->where('statut', 'envoye')->where('sent_at', '>=', now()->subDays($jours))->orderByDesc('sent_at')->get();
        foreach ($envois->groupBy('email') as $email => $liste) {
            $depuis = Carbon::parse($liste->min('sent_at'));
            try {
                $r = Http::withHeaders(['api-key' => $cle, 'accept' => 'application/json'])->timeout(20)->retry(2, 2000, throw: false)
                    ->get('https://api.brevo.com/v3/smtp/statistics/events', ['email' => $email, 'startDate' => $depuis->toDateString(), 'endDate' => now()->toDateString(), 'limit' => 500]);
                if (!$r->successful()) {
                    throw new \RuntimeException('HTTP ' . $r->status());
                }
                $evts = collect($r->json('events') ?? []);
            } catch (\Throwable $e) {
                Log::warning('Prospection : suivi Brevo impossible', ['email' => $email, 'erreur' => $e->getMessage()]);
                $st['erreurs']++;
                continue;
            }
            foreach ($liste as $env) {
                // Événements de CET e-mail : même objet, après l'envoi.
                $mien = $evts->filter(fn ($e) => isset($e['date']) && Carbon::parse($e['date'])->gte(Carbon::parse($env->sent_at)->subMinutes(2))
                    && ($env->sujet === null || trim((string) ($e['subject'] ?? '')) === trim((string) $env->sujet)));
                $premier = fn (array $types) => ($d = $mien->filter(fn ($e) => in_array($e['event'] ?? '', $types, true))->pluck('date')->sort()->first()) ? Carbon::parse($d)->utc() : null;
                $ouvertures = $mien->filter(fn ($e) => in_array($e['event'] ?? '', ['opened', 'uniqueOpened', 'proxyOpen', 'unique_proxy_open'], true))->count();
                $rejet = $mien->first(fn ($e) => in_array($e['event'] ?? '', self::REJETS, true));
                $maj = array_filter([
                    'delivre_le' => $premier(['delivered']),
                    'ouvert_le' => $premier(['opened', 'uniqueOpened', 'proxyOpen', 'unique_proxy_open']),
                    'clic_le' => $premier(['clicks', 'click']),
                    'spam_le' => $premier(['spam']),
                    'rejet' => $rejet['event'] ?? null,
                ]) + ['ouvertures' => $ouvertures, 'suivi_le' => now()];
                DB::table('prospect_envois')->where('id', $env->id)->update($maj);
                if (!empty($maj['clic_le'])) {
                    DB::table('prospects')->where('id', $env->prospect_id)->whereNull('clic_le')->update(['clic_le' => $maj['clic_le']]);
                }
                if ($premier(['unsubscribed'])) {
                    DB::table('prospects_desinscrits')->insertOrIgnore(['email' => $email, 'created_at' => now()]);
                    DB::table('prospects')->where('id', $env->prospect_id)->update(['statut' => 'desinscrit', 'updated_at' => now()]);
                }
                if (in_array($rejet['event'] ?? '', ['hardBounces', 'invalid', 'blocked'], true)) {
                    DB::table('prospects')->where('id', $env->prospect_id)->whereIn('statut', ['pret', 'envoye'])
                        ->update(['note' => 'Adresse rejetée par la messagerie (' . $rejet['event'] . ') : à corriger.', 'updated_at' => now()]);
                }
                $st['suivis']++;
            }
            usleep(150000);
        }
        return $st;
    }
}
