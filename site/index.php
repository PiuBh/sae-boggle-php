<?php
// Page 1 : accueil.
require __DIR__ . '/session.php';

$titre_page = 'Accueil';

// Grille décorative. Le mot BOGGLE y est caché (B, O, G, puis G, L, E sur la ligne du dessous, de droite à gauche).
$grille = [
    ['B', 'O', 'G', 'T'],
    ['E', 'L', 'G', 'A'],
    ['M', 'O', 'T', 'S'],
    ['Qu', 'I', 'R', 'E'],
];

$connecte = isset($_SESSION['id_joueur']);

require __DIR__ . '/haut.php';
?>
<h1>Boggle</h1>

<div class="plateau" aria-hidden="true">
    <?php foreach ($grille as $ligne): ?>
        <?php foreach ($ligne as $lettre): ?>
            <span class="de"><?= e($lettre) ?></span>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>

<p>Reliez des lettres voisines sur la grille pour former un maximum de mots avant la fin du temps.
    Affrontez d'autres joueurs en ligne et comparez vos scores à la fin de chaque partie.</p>

<div class="actions">
    <?php if ($connecte): ?>
        <a class="bouton" href="espace.php">Accéder à mes parties</a>
    <?php else: ?>
        <a class="bouton" href="connexion.php">Se connecter</a>
        <a class="bouton bouton-secondaire" href="inscription.php">Créer un compte</a>
        <a href="mot_de_passe_oublie.php">Mot de passe oublié ?</a>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/bas.php'; ?>
