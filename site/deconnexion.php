<?php
// Déconnexion : seulement en POST avec jeton CSRF, sinon une simple image ou un lien
// sur un autre site suffirait à déconnecter le joueur.
require __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}
verifier_csrf();

// Pas besoin d'effacer le cookie : use_strict_mode (session.php) refuse un identifiant de session détruit.
$_SESSION = [];
session_destroy();

header('Location: index.php');
exit;
