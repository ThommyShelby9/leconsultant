{{-- Prospection : présentation du Consultant à une entreprise titulaire de marchés publics (02/12/2026). --}}
@php($site = config('legal.site', 'leconsultant.bj'))
@php($p = $prospect)
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Le Consultant — appels d'offres du Bénin</title></head>
<body style="margin:0;padding:0;background:#f5f4f0;font-family:Arial,Helvetica,sans-serif;color:#2f3542">
<div style="display:none;max-height:0;overflow:hidden">{{ $total }} appels d'offres ouverts en ce moment au Bénin, reçus chaque matin par e-mail.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f4f0;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden">
    <tr><td style="background:#0136ba;padding:22px 28px;border-bottom:4px solid #ff5858">
        <img src="https://{{ $site }}/assets/img/logo-leconsultant-blanc.png" alt="Le Consultant" width="170" style="display:block;width:170px;max-width:60%;height:auto;border:0">
        <div style="color:#cfe0ff;font-size:13px;margin-top:8px">Tous les appels d'offres du Bénin, par e-mail</div>
    </td></tr>
    <tr><td style="padding:26px 28px 6px">
        <p style="margin:0 0 10px;font-size:17px;font-weight:bold;color:#14181f">Bonjour,</p>
        @if (!$relance)
            <p style="margin:0 0 10px;font-size:15px;line-height:1.6">
                @if ($p->dernier_objet)
                    {{ $p->raison_sociale }} figure parmi les entreprises retenues pour un marché public{{ $p->derniere_autorite ? ' de ' . $p->derniere_autorite : '' }} :
                    <em>« {{ \Illuminate\Support\Str::limit($p->dernier_objet, 160) }} »</em>. Félicitations.
                @elseif ($p->origine === 'portail')
                    {{ $p->raison_sociale }} figure parmi les titulaires de marchés publics au Bénin.
                @else
                    Nous nous permettons de vous présenter Le Consultant, le service de veille des marchés publics au Bénin.
                @endif
            </p>
            <p style="margin:0 0 6px;font-size:15px;line-height:1.6">
                Le Consultant rassemble chaque jour les appels d'offres publiés au Bénin (portail des marchés publics, sociétés d'État, ministères, communes, partenaires)
                et vous envoie par e-mail ceux de votre secteur{{ $p->nature ? ' (' . $p->nature . ')' : '' }}, dès leur publication.
            </p>
        @else
            <p style="margin:0 0 6px;font-size:15px;line-height:1.6">
                Petit rappel : <strong>{{ $total }} appels d'offres sont ouverts en ce moment au Bénin</strong>. Avec une alerte Le Consultant,
                {{ $p->raison_sociale }} reçoit chaque matin ceux de son secteur{{ $p->nature ? ' (' . $p->nature . ')' : '' }}, sans avoir à les chercher.
            </p>
        @endif
    </td></tr>
    @if ($apercu)
        <tr><td style="padding:8px 28px 0;font-size:12px;font-weight:bold;color:#6b7280;text-transform:uppercase;letter-spacing:.04em">Ouverts en ce moment : quelques exemples</td></tr>
        @foreach ($apercu as $o)
            <tr><td style="padding:10px 28px 0">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e3dc;border-radius:12px">
                    <tr><td style="padding:14px 16px">
                        <div style="font-size:12px;color:#6b7280;font-weight:bold;text-transform:uppercase;letter-spacing:.04em">{{ $o->autName }}</div>
                        <div style="font-size:15px;font-weight:bold;color:#14181f;margin:6px 0 8px;line-height:1.4">{{ $o->titre }}</div>
                        <div style="font-size:13px;color:#2f3542">Clôture : <strong style="color:#d93838">{{ \Carbon\Carbon::parse($o->dateExpiration)->translatedFormat('d F Y') }}</strong></div>
                    </td></tr>
                </table>
            </td></tr>
        @endforeach
    @endif
    <tr><td align="center" style="padding:24px 28px 8px">
        <a href="{{ $urlEssai }}" style="display:inline-block;background:#d93838;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:13px 28px;border-radius:999px">Créer mon alerte</a>
        <div style="font-size:13px;color:#6b7280;margin-top:10px">Choisissez vos secteurs et vos zones en deux minutes.</div>
    </td></tr>
    <tr><td style="padding:14px 28px 22px;font-size:14px;color:#2f3542;line-height:1.6">
        Une question ? Répondez simplement à cet e-mail.<br>L'équipe Le Consultant
    </td></tr>
    <tr><td style="background:#fafaf8;padding:16px 28px;font-size:12px;color:#6b7280;line-height:1.6">
        @if ($p->origine === 'portail')Vous recevez ce message car {{ $p->raison_sociale }} figure parmi les entreprises titulaires de marchés publics publiées sur le portail des marchés publics du Bénin.@else Vous recevez ce message car {{ $p->raison_sociale }} intervient dans les marchés publics au Bénin.@endif
        <a href="{{ $urlStop }}" style="color:#0136ba">Ne plus recevoir nos messages</a>.<br>
        {{ config('legal.editeur.nom') }}, {{ config('legal.editeur.adresse') }} — <a href="https://{{ $site }}" style="color:#0136ba">{{ $site }}</a>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
