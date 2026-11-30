{{-- Relance d'un inscrit sans abonnement : aperçu des offres qui correspondent à son alerte (détail réservé aux abonnés). --}}
@php($nom = $user->nomSociete ?: trim(($user->prenoms ?? '') . ' ' . ($user->nom ?? '')))
@php($site = config('legal.site', 'leconsultant.bj'))
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vos appels d'offres — Le Consultant</title></head>
<body style="margin:0;padding:0;background:#f5f4f0;font-family:Arial,Helvetica,sans-serif;color:#2f3542">
<div style="display:none;max-height:0;overflow:hidden">{{ $total }} appel{{ $total > 1 ? 's' : '' }} d'offres ouvert{{ $total > 1 ? 's' : '' }} correspond{{ $total > 1 ? 'ent' : '' }} à vos critères.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f4f0;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden">
    <tr><td style="background:#0136ba;padding:22px 28px;border-bottom:4px solid #ff5858">
        <img src="https://{{ $site }}/assets/img/logo-leconsultant-blanc.png" alt="Le Consultant" width="170" style="display:block;width:170px;max-width:60%;height:auto;border:0">
        <div style="color:#cfe0ff;font-size:13px;margin-top:8px">Tous les appels d'offres du Bénin, par e-mail</div>
    </td></tr>
    <tr><td style="padding:26px 28px 6px">
        <p style="margin:0 0 10px;font-size:17px;font-weight:bold;color:#14181f">Bonjour{{ $nom ? ' ' . $nom : '' }},</p>
        <p style="margin:0 0 6px;font-size:15px;line-height:1.6">
            En ce moment, <strong>{{ $total }} appel{{ $total > 1 ? 's' : '' }} d'offres ouvert{{ $total > 1 ? 's' : '' }}</strong> correspond{{ $total > 1 ? 'ent' : '' }} à l'alerte que vous avez créée.
            Votre alerte n'est pas encore active : abonnez-vous pour recevoir chaque nouvel avis dès sa publication, avec tous les détails.
        </p>
    </td></tr>
    <tr><td style="padding:8px 28px 0;font-size:12px;font-weight:bold;color:#6b7280;text-transform:uppercase;letter-spacing:.04em">{{ count($apercu) < $total ? 'Aperçu : les clôtures les plus proches' : 'Les offres' }}</td></tr>
    @foreach ($apercu as $o)
        <tr><td style="padding:10px 28px 0">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e3dc;border-radius:12px">
                <tr><td style="padding:14px 16px">
                    <div style="font-size:12px;color:#6b7280;font-weight:bold;text-transform:uppercase;letter-spacing:.04em">{{ $o->autName }}</div>
                    <div style="font-size:15px;font-weight:bold;color:#14181f;margin:6px 0 8px;line-height:1.4">{{ $o->titre }}</div>
                    <div style="font-size:13px;color:#2f3542;line-height:1.6">
                        Clôture : <strong style="color:#d93838">{{ \Carbon\Carbon::parse($o->dateExpiration)->translatedFormat('d F Y') }}</strong><br>
                        <span style="color:#9aa0a6">Référence, caution, lieu de dépôt et dossier : réservés aux abonnés</span>
                    </div>
                </td></tr>
            </table>
        </td></tr>
    @endforeach
    @if ($total > count($apercu))
        <tr><td style="padding:12px 28px 0;font-size:14px;color:#2f3542">… et {{ $total - count($apercu) }} autre{{ $total - count($apercu) > 1 ? 's' : '' }} offre{{ $total - count($apercu) > 1 ? 's' : '' }} pour vous.</td></tr>
    @endif
    <tr><td align="center" style="padding:24px 28px 8px">
        <a href="{{ $urlAbonner }}" style="display:inline-block;background:#d93838;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:13px 28px;border-radius:999px">Activer mon alerte</a>
        @if ($prixMin)
            <div style="font-size:13px;color:#6b7280;margin-top:10px">À partir de {{ number_format($prixMin, 0, ',', ' ') }} F CFA par mois, paiement Mobile Money.</div>
        @endif
    </td></tr>
    <tr><td style="padding:14px 28px 22px;font-size:13px;color:#6b7280;line-height:1.5">
        Connectez-vous avec l'adresse {{ $user->email }} et le mot de passe choisi à l'inscription, puis choisissez votre formule.
    </td></tr>
    <tr><td style="background:#fafaf8;padding:16px 28px;font-size:12px;color:#6b7280;line-height:1.6">
        Vous recevez ce message car vous avez créé une alerte sur <a href="https://{{ $site }}" style="color:#0136ba">{{ $site }}</a>.
        <a href="{{ $urlStop }}" style="color:#0136ba">Ne plus recevoir ces rappels</a>.<br>
        {{ config('legal.editeur.nom') }}, {{ config('legal.editeur.adresse') }} — <a href="mailto:{{ config('legal.editeur.email') }}" style="color:#0136ba">{{ config('legal.editeur.email') }}</a>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
