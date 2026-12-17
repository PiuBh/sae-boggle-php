<?php
// Information des joueurs sur leurs données personnelles (RGPD). Texte fixe, sans base de données.
require __DIR__ . '/session.php';

$titre_page = 'Données personnelles';

require __DIR__ . '/haut.php';
?>
<h1>Données personnelles</h1>

<div class="texte">
    <p>Boggle en ligne est un projet étudiant de Piyush Bhatt (SAE, BUT Informatique, IUT Gustave Eiffel).
        Cette page explique quelles données le site garde, pourquoi, et pendant combien de temps.</p>

    <h2>Pourquoi ces données</h2>
    <ul>
        <li><strong>Votre compte</strong> : vous permettre de vous connecter et d'accéder à vos parties.</li>
        <li><strong>La récupération du mot de passe</strong> : vous envoyer un lien si vous l'avez oublié.</li>
        <li><strong>La sécurité</strong> : limiter les tentatives de connexion répétées.</li>
    </ul>
    <p>Base légale pour la gestion de votre compte (connexion et récupération du mot de passe) :
        exécution du service demandé.</p>

    <h2>Les données gardées</h2>
    <ul>
        <li>Votre pseudo et votre adresse e-mail (obligatoires pour créer un compte).</li>
        <li>Votre mot de passe, uniquement sous forme d'empreinte (hachage) : personne ne peut le relire.</li>
        <li>La date de création du compte et la date de votre dernière connexion.</li>
        <li>Pour la sécurité, une empreinte de votre pseudo ou de votre adresse IP lors d'un échec de connexion
            ou d'une demande de réinitialisation : jamais le pseudo ni l'adresse IP en clair.</li>
        <li>Un seul cookie, celui de la session, nécessaire pour rester connecté. Aucun cookie publicitaire
            ni de mesure d'audience.</li>
    </ul>
    <p>Le site ne demande ni nom, ni prénom, ni date de naissance, ni téléphone, ni adresse postale.</p>

    <h2>Combien de temps</h2>
    <ul>
        <li>Compte : supprimé 12 mois après votre dernière connexion.</li>
        <li>Lien de réinitialisation du mot de passe : valable 1 heure, puis supprimé.</li>
        <li>Traces des tentatives de connexion : 1 heure.</li>
        <li>Journaux techniques de l'hébergeur : durée fixée par l'hébergeur.</li>
    </ul>

    <h2>Qui les héberge</h2>
    <p>Le site est hébergé par Render et la base de données par Neon. Ces deux sociétés sont américaines : la région choisie,
        Francfort, fixe le lieu des serveurs, pas le droit auquel ces sociétés sont soumises.
        Pour vous envoyer le courriel de réinitialisation,
        votre adresse e-mail et le lien passent par un relais d'envoi (tfressin.fr), qui ne les conserve pas en clair.
        Vos données ne sont transmises à personne d'autre.</p>
    <p>En ligne, ce courriel peut mettre plusieurs minutes à arriver, et se trouver dans vos indésirables.
        Seules les adresses universitaires reçoivent des courriels.</p>

    <h2>Vos droits</h2>
    <p>Vous pouvez demander à consulter, corriger ou supprimer vos données, ou vous opposer à leur utilisation,
        en écrivant à : piyush.bhatt@edu.univ-eiffel.fr.</p>
    <p>Si vous estimez que vos droits ne sont pas respectés, vous pouvez adresser une réclamation à la CNIL.</p>
</div>
<?php require __DIR__ . '/bas.php'; ?>
