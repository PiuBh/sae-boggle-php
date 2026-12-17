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

// On vide la session, puis on la détruit côté serveur : son identifiant ne vaut plus rien.
// Pas besoin d'effacer le cookie : s'il revient, use_strict_mode (session.php) refuse cet
// identifiant inconnu et en crée un nouveau, sur une session vide.
$_SESSION = [];
session_destroy();

header('Location: index.php');
exit;
