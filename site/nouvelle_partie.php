<?php
// Page provisoire : tient la place du futur jeu.
require __DIR__ . '/session.php';
exiger_connexion();

$titre_page = 'Nouvelle partie';

require __DIR__ . '/haut.php';
?>
<h1>Nouvelle partie</h1>

<p>Création de partie bientôt disponible.</p>

<div class="actions">
    <a class="bouton" href="espace.php">Retour à mes parties</a>
</div>
<?php require __DIR__ . '/bas.php'; ?>
