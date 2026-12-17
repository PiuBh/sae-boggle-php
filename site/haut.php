<?php
// Début commun des pages. Chaque page inclut session.php et définit $titre_page avant ce fichier.

// Ouvert directement dans le navigateur, sans page qui l'inclut : rien à afficher.
if (!isset($titre_page)) {
    http_response_code(404);
    exit;
}

$lettresLogo = ['B', 'O', 'G', 'G', 'L', 'E'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre_page) ?> - Boggle en ligne</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="entete">
        <a class="logo" href="index.php" aria-label="Boggle, retour à l'accueil">
            <?php foreach ($lettresLogo as $lettre): ?>
                <span><?= e($lettre) ?></span>
            <?php endforeach; ?>
        </a>
    </header>
    <main>
