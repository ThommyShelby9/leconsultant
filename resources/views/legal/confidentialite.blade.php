@extends('legal.layout', ['titre' => 'Politique de confidentialité'])

@section('legal')
    @php($e = config('legal.editeur'))
    <p>{{ $e['nom'] }}, éditeur de {{ config('legal.site') }}, est responsable du traitement des données personnelles collectées sur le site.
        Ce traitement respecte la loi n° 2017-20 du 20 avril 2018 portant Code du numérique en République du Bénin (livre V, protection des
        données à caractère personnel).</p>

    <h2>Données collectées et finalités</h2>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Données</th><th>Pourquoi</th><th>Base</th></tr></thead>
        <tbody>
            <tr><td>Nom, prénom ou raison sociale, e-mail, téléphone, mot de passe (chiffré)</td><td>Création et gestion du compte, connexion</td><td>Contrat</td></tr>
            <tr><td>Critères d'alertes (mots-clés, secteurs, zones…)</td><td>Sélection et envoi des avis</td><td>Contrat</td></tr>
            <tr><td>Paiements : montant, formule, référence, date, statut, numéro de téléphone payeur</td><td>Activation de l'abonnement, comptabilité, litiges</td><td>Contrat, obligation légale</td></tr>
            <tr><td>Historique des envois d'alertes</td><td>Ne jamais envoyer deux fois le même avis</td><td>Contrat</td></tr>
            <tr><td>Adresse IP, journaux techniques</td><td>Sécurité du site, prévention des abus</td><td>Intérêt légitime</td></tr>
        </tbody>
    </table></div>
    <p>Aucune donnée n'est vendue ni utilisée à des fins publicitaires.</p>

    <h2>Destinataires</h2>
    <ul>
        <li>L'équipe de l'éditeur, dans la limite de ses fonctions ;</li>
        <li>PayPlus, prestataire de paiement, pour les données nécessaires au paiement ;</li>
        <li>Brevo (Sendinblue), prestataire d'envoi des e-mails, établi dans l'Union européenne ;</li>
        <li>l'hébergeur du site ;</li>
        <li>les autorités, sur réquisition légale.</li>
    </ul>
    <p>Les envois par Brevo impliquent un transfert de données hors du Bénin, encadré par les garanties contractuelles de ce prestataire.</p>

    <h2>Durées de conservation</h2>
    <ul>
        <li>Compte et alertes : pendant la vie du compte, puis trois ans après la dernière connexion ou la fin du dernier abonnement ;</li>
        <li>pièces de paiement : dix ans (obligations comptables) ;</li>
        <li>journaux techniques : douze mois au plus.</li>
    </ul>

    <h2>Cookies</h2>
    <p>Le site n'utilise que des cookies techniques nécessaires à son fonctionnement (session, protection des formulaires). Aucun cookie publicitaire
        ni de mesure d'audience tiers n'est déposé.</p>

    <h2>Sécurité</h2>
    <p>Connexion chiffrée (HTTPS), mots de passe chiffrés, accès d'administration restreint par rôle, dossiers d'appels d'offres servis aux seuls
        utilisateurs connectés.</p>

    <h2>Vos droits</h2>
    <p>Vous pouvez accéder à vos données, les rectifier, les faire effacer, vous opposer à leur traitement ou en demander la portabilité, en écrivant
        à <a href="mailto:{{ $e['email'] }}">{{ $e['email'] }}</a>. La plupart de vos informations sont aussi modifiables depuis votre espace.
        Une réponse vous est apportée sous un mois. Vous pouvez également saisir l'Autorité de protection des données à caractère personnel (APDP)
        du Bénin.</p>
@endsection
