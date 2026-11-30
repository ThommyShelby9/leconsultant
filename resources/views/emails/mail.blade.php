{{-- Confirmation de l'adresse e-mail à la création du compte (parcours « Créer une alerte »).
     Variables : $url (lien signé), $nom, $validite (texte, ex. « 48 heures »). Styles en ligne : les messageries ignorent les CSS externes. --}}
@php($site = config('legal.site', 'leconsultant.bj'))
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Confirmez votre adresse e-mail — Le Consultant</title></head>
<body style="margin:0;padding:0;background:#f5f4f0;font-family:Arial,Helvetica,sans-serif;color:#2f3542">
<div style="display:none;max-height:0;overflow:hidden">Un clic pour confirmer votre adresse et recevoir vos alertes appels d'offres.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f4f0;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden">
    <tr><td style="background:#0136ba;padding:22px 28px;border-bottom:4px solid #ff5858">
        <img src="https://{{ $site }}/assets/img/logo-leconsultant-blanc.png" alt="Le Consultant" width="170" style="display:block;width:170px;max-width:60%;height:auto;border:0">
        <div style="color:#cfe0ff;font-size:13px;margin-top:8px">Tous les appels d'offres du Bénin, par e-mail</div>
    </td></tr>
    <tr><td style="padding:28px 28px 6px">
        <p style="margin:0 0 12px;font-size:17px;font-weight:bold;color:#14181f">Bonjour{{ !empty($nom) ? ' ' . $nom : '' }},</p>
        <p style="margin:0 0 12px;font-size:15px;line-height:1.6">Bienvenue sur Le Consultant. Votre compte est créé.</p>
        <p style="margin:0 0 4px;font-size:15px;line-height:1.6">Confirmez votre adresse e-mail pour être sûr de recevoir vos alertes. Vous serez prévenu dès qu'un appel d'offres correspond à vos critères.</p>
    </td></tr>
    <tr><td align="center" style="padding:22px 28px">
        <a href="{{ $url }}" style="display:inline-block;background:#d93838;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:13px 28px;border-radius:999px">Confirmer mon adresse e-mail</a>
    </td></tr>
    <tr><td style="padding:0 28px 8px">
        <p style="margin:0 0 8px;font-size:13px;color:#6b7280;line-height:1.5">Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :</p>
        <p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;background:#f5f4f0;border-radius:8px;padding:10px 12px"><a href="{{ $url }}" style="color:#0136ba">{{ $url }}</a></p>
        <p style="margin:12px 0 0;font-size:13px;color:#6b7280">Ce lien est valable {{ $validite ?? '48 heures' }}.</p>
    </td></tr>
    <tr><td style="padding:18px 28px 24px">
        <p style="margin:0;font-size:13px;color:#6b7280;line-height:1.5">Vous n'avez pas créé de compte sur Le Consultant ? Ignorez simplement ce message, aucune alerte ne vous sera envoyée sans votre accord.</p>
    </td></tr>
    <tr><td style="background:#fafaf8;padding:16px 28px;font-size:12px;color:#6b7280;line-height:1.6">
        <a href="https://{{ $site }}" style="color:#0136ba;font-weight:bold;text-decoration:none">{{ $site }}</a> — un service de {{ config('legal.editeur.nom') }}, {{ config('legal.editeur.adresse') }}.<br>
        Une question ? Écrivez-nous à <a href="mailto:{{ config('legal.editeur.email') }}" style="color:#0136ba">{{ config('legal.editeur.email') }}</a>.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
