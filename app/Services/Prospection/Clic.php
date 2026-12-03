<?php

namespace App\Services\Prospection;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Vrai clic ou clic automatique (03/12/2026). Les messageries d'entreprise et les antivirus ouvrent les liens d'un
 * e-mail pour les analyser, souvent dans les secondes qui suivent la réception ; les aperçus de lien (WhatsApp,
 * Facebook…) font de même quand l'e-mail est transféré. Seul un clic depuis un vrai navigateur, au moins 30 secondes
 * après l'envoi, compte comme un clic de la personne.
 */
class Clic
{
    private const ROBOTS = '/bot|crawl|spider|slurp|preview|scanner|scan|curl|wget|python|java\/|go-http|libwww|httpclient|axios|node-fetch|okhttp|headless|phantom|'
        . 'microsoft office|ms-office|outlook|safelinks|proofpoint|mimecast|barracuda|symantec|forcepoint|trend ?micro|sophos|fortinet|cisco|'
        . 'google-safety|googleimageproxy|feedfetcher|yahoo! slurp|facebookexternalhit|facebot|whatsapp|telegrambot|twitterbot|linkedinbot|skypeuripreview|discordbot|slackbot/i';

    /** Enregistre le passage et met à jour l'entreprise si c'est un vrai clic. */
    public function noter(object $p, Request $request): bool
    {
        $ua = mb_substr((string) $request->userAgent(), 0, 500);
        $motif = null;
        if ($ua === '') {
            $motif = 'sans navigateur';
        } elseif (preg_match(self::ROBOTS, $ua, $m)) {
            $motif = 'robot ou analyse de lien (' . mb_substr($m[0], 0, 40) . ')';
        } elseif (!preg_match('/mozilla|opera/i', $ua)) {
            $motif = 'pas un navigateur';
        } elseif ($request->isMethod('head')) {
            $motif = 'vérification du lien';
        } else {
            $envoi = DB::table('prospect_envois')->where('prospect_id', $p->id)->where('statut', 'envoye')->orderByDesc('sent_at')->first(['sent_at']);
            if ($envoi && Carbon::parse($envoi->sent_at)->diffInSeconds(now()) < 30) {
                $motif = 'moins de 30 s après l\'envoi (analyse automatique)';
            }
        }
        $reel = $motif === null;
        DB::table('prospect_clics')->insert(['prospect_id' => $p->id, 'reel' => $reel, 'motif' => $motif, 'appareil' => self::appareil($ua),
            'user_agent' => $ua ?: null, 'ip' => $request->ip(), 'created_at' => now()]);
        if ($reel) {
            DB::table('prospects')->where('id', $p->id)->update(['clics_reels' => DB::raw('clics_reels + 1'), 'clic_le' => DB::raw('coalesce(clic_le, now())'), 'updated_at' => now()]);
        }
        return $reel;
    }

    /** « Chrome · Android », « Safari · iPhone »… */
    public static function appareil(string $ua): ?string
    {
        if ($ua === '') {
            return null;
        }
        $nav = match (true) {
            (bool) preg_match('/edg\//i', $ua) => 'Edge', (bool) preg_match('/opr\/|opera/i', $ua) => 'Opera',
            (bool) preg_match('/samsungbrowser/i', $ua) => 'Samsung Internet', (bool) preg_match('/chrome|crios/i', $ua) => 'Chrome',
            (bool) preg_match('/firefox|fxios/i', $ua) => 'Firefox', (bool) preg_match('/safari/i', $ua) => 'Safari', default => 'Autre',
        };
        $os = match (true) {
            (bool) preg_match('/iphone/i', $ua) => 'iPhone', (bool) preg_match('/ipad/i', $ua) => 'iPad', (bool) preg_match('/android/i', $ua) => 'Android',
            (bool) preg_match('/windows/i', $ua) => 'Windows', (bool) preg_match('/mac os/i', $ua) => 'Mac', (bool) preg_match('/linux/i', $ua) => 'Linux', default => 'autre',
        };
        return "{$nav} · {$os}";
    }
}
