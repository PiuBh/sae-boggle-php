<?php
// Inclus en tête de chaque page : réglages de sécurité et démarrage de la session.
require_once __DIR__ . '/fonctions.php';

// Une erreur PHP affichée révèle des chemins et du code : elle va seulement dans le journal.
ini_set('display_errors', '0');

// Refuse un identifiant de session inventé par le visiteur (fixation de session).
ini_set('session.use_strict_mode', '1');
// L'identifiant de session ne passe jamais dans l'URL, où il pourrait fuiter.
ini_set('session.use_only_cookies', '1');
// 1800 secondes = les 30 minutes d'inactivité contrôlées plus bas : avec la valeur par défaut (24 minutes),
// PHP pourrait effacer la session avant.
ini_set('session.gc_maxlifetime', '1800');

// Sur Render, PHP reçoit la requête en HTTP depuis le proxy : X-Forwarded-Proto dit si le visiteur est en HTTPS.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,   // en local (http) le cookie doit quand même passer
    'httponly' => true,     // JavaScript ne peut pas lire le cookie, même en cas de XSS
    'samesite' => 'Lax',    // le cookie ne part pas avec un formulaire posté depuis un autre site
]);

envoyer_en_tetes_securite();
session_start();

// Au-delà de 30 minutes sans activité, on repart d'une session vide (poste partagé, session oubliée ouverte).
$dureeMax = 30 * 60;
if (isset($_SESSION['derniere_activite']) && time() - $_SESSION['derniere_activite'] > $dureeMax) {
    $_SESSION = [];
    // true : l'ancienne session est détruite côté serveur, et un nouvel identifiant est envoyé.
    session_regenerate_id(true);
}
$_SESSION['derniere_activite'] = time();
