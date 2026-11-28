@php($nom = $user->nomSociete ?: trim(($user->prenoms ?? '') . ' ' . ($user->nom ?? '')))
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vos alertes Le Consultant</title></head>
<body style="margin:0;padding:0;background:#f5f4f0;font-family:Arial,Helvetica,sans-serif;color:#2f3542">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f4f0;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden">
    <tr><td style="background:#0136ba;padding:22px 28px;border-bottom:4px solid #ff5858">
        <div style="color:#ffffff;font-size:20px;font-weight:bold">Le Consultant</div>
        <div style="color:#cfe0ff;font-size:13px;margin-top:4px">Vos alertes appels d'offres</div>
    </td></tr>
    <tr><td style="padding:26px 28px 8px">
        <p style="margin:0 0 6px;font-size:16px">Bonjour {{ $nom ?: '' }},</p>
        <p style="margin:0 0 4px;font-size:15px;line-height:1.5">{{ count($offres) > 1 ? count($offres) . ' nouvelles offres correspondent' : 'Une nouvelle offre correspond' }} à vos alertes.</p>
    </td></tr>
    @foreach ($offres as $o)
        <tr><td style="padding:10px 28px">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e3dc;border-radius:12px">
                <tr><td style="padding:16px 18px">
                    <div style="font-size:12px;color:#6b7280;font-weight:bold;text-transform:uppercase;letter-spacing:.04em">{{ $o->autName }}</div>
                    <div style="font-size:16px;font-weight:bold;color:#14181f;margin:6px 0 10px;line-height:1.4">{{ $o->titre }}</div>
                    <div style="font-size:13px;color:#2f3542;line-height:1.6">
                        @if (!empty($o->procedure))<span style="display:inline-block;background:#e8eefb;color:#0136ba;font-weight:bold;font-size:12px;padding:2px 8px;border-radius:999px;margin-bottom:6px">{{ \App\Support\MarchesPublics::PROCEDURES[$o->procedure] ?? $o->procedure }}</span><br>@endif
                        Référence : <strong>{{ $o->reference }}</strong><br>
                        Clôture : <strong style="color:#d93838">{{ \Carbon\Carbon::parse($o->dateExpiration)->translatedFormat('d F Y') }}{{ !empty($o->heure_limite) ? ' à ' . $o->heure_limite : '' }}</strong>
                        @if (!empty($o->caution))<br>Caution : {{ $o->caution }}@endif
                        @if (!empty($o->financement))<br>Financement : {{ $o->financement }}@endif
                        @if ($o->dateOuverture)<br>Ouverture des plis : {{ \Carbon\Carbon::parse($o->dateOuverture)->translatedFormat('d F Y') }}{{ $o->heureOuverture ? ' à ' . substr($o->heureOuverture, 0, 5) : '' }}@endif
                        @if ($o->lieu_depot)<br>Dépôt : {{ $o->lieu_depot }}@endif
                    </div>
                </td></tr>
            </table>
        </td></tr>
    @endforeach
    <tr><td align="center" style="padding:18px 28px 26px">
        <a href="{{ route('offre') }}" style="display:inline-block;background:#d93838;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:999px">Voir les offres et les dossiers</a>
    </td></tr>
    <tr><td style="background:#fafaf8;padding:16px 28px;font-size:12px;color:#6b7280;line-height:1.5">
        Vous recevez cet e-mail car vous avez créé une alerte sur Le Consultant.
        <a href="{{ route('mes-alertes') }}" style="color:#0136ba">Gérer mes alertes</a> (pause ou suppression).
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
