<?php
// Page 2 : espace joueur, réservé aux joueurs connectés (vérifié côté serveur à chaque chargement).
require __DIR__ . '/session.php';
exiger_connexion();

$titre_page = 'Mes parties';

// Parties fictives en dur. Les codes d'état sont ceux de la colonne partie.etat,
// pour pouvoir brancher la vraie liste plus tard sans changer l'affichage.
$parties = [
    ['nom' => 'Partie express', 'etat' => 'en_cours',   'joueurs' => 3, 'date' => '12/12/2026'],
    ['nom' => 'Défi du soir',   'etat' => 'en_attente', 'joueurs' => 1, 'date' => '12/12/2026'],
    ['nom' => 'Revanche',       'etat' => 'terminee',   'joueurs' => 4, 'date' => '10/12/2026'],
    ['nom' => 'Grille 5x5',     'etat' => 'terminee',   'joueurs' => 2, 'date' => '08/12/2026'],
];

$libellesEtat = [
    'en_attente' => 'En attente',
    'en_cours'   => 'En cours',
    'terminee'   => 'Terminée',
];

require __DIR__ . '/haut.php';
?>
<h1>Bonjour <?= e($_SESSION['pseudo']) ?></h1>

<div class="actions">
    <a class="bouton" href="nouvelle_partie.php">Nouvelle partie</a>
    <form method="post" action="deconnexion.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="bouton-secondaire">Se déconnecter</button>
    </form>
</div>

<div class="tableau-conteneur">
    <table>
        <caption>Mes parties</caption>
        <thead>
            <tr>
                <th scope="col">Partie</th>
                <th scope="col">État</th>
                <th scope="col">Joueurs</th>
                <th scope="col">Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($parties as $partie): ?>
                <tr>
                    <td><?= e($partie['nom']) ?></td>
                    <td><span class="etat etat-<?= e($partie['etat']) ?>"><?= e($libellesEtat[$partie['etat']]) ?></span></td>
                    <td><?= e($partie['joueurs']) ?></td>
                    <td><?= e($partie['date']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="note">Parties d'exemple : l'historique réel arrivera avec le jeu.</p>
<?php require __DIR__ . '/bas.php'; ?>
