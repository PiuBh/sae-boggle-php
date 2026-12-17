<?php
// Crée la connexion PDO à PostgreSQL et la retourne.
// Usage dans une page : $pdo = require __DIR__ . '/db.php';
require_once __DIR__ . '/fonctions.php';

// En ligne : variables d'environnement DB_* (Render, Neon). En local : config.local.php,
// où les anciennes clés en français restent acceptées.
$hote        = lire_config_secours('DB_HOST', 'hote');
$port        = lire_config_secours('DB_PORT', 'port');
$base        = lire_config_secours('DB_NAME', 'base');
$utilisateur = lire_config_secours('DB_USER', 'utilisateur');
$motDePasse  = lire_config_secours('DB_PASS', 'mot_de_passe');

// 5432 est le port par défaut de PostgreSQL : un port vide rendrait la connexion impossible.
if ($port === '') {
    $port = '5432';
}

if ($hote === '' || $base === '') {
    // Sans configuration on ne peut rien faire ; le détail va dans le journal, pas à l'écran.
    error_log('db.php : configuration de la base absente (variables DB_* ou config.local.php).');
    http_response_code(500);
    exit('Service momentanément indisponible.');
}

$dsn = 'pgsql:host=' . $hote . ';port=' . $port . ';dbname=' . $base;

// Neon exige une connexion chiffrée (sslmode=require) ; en local on s'en passe.
$sslmode = lire_config('DB_SSLMODE');
if ($sslmode !== '') {
    $dsn .= ';sslmode=' . $sslmode;
}

try {
    $pdo = new PDO($dsn, $utilisateur, $motDePasse, [
        // Les erreurs SQL deviennent des exceptions : on ne les ignore pas par accident.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Vraies requêtes préparées côté serveur : les valeurs ne sont jamais collées dans le SQL.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Détail technique dans le journal du serveur (par sécurité, on retire le mot de passe du texte).
    error_log('db.php : connexion impossible : ' . str_replace($motDePasse, '***', $e->getMessage()));
    // À l'écran : message générique, pour ne rien révéler sur l'infrastructure.
    http_response_code(500);
    exit('Service momentanément indisponible.');
}

// On ne garde pas les identifiants en mémoire plus longtemps que nécessaire.
unset($utilisateur, $motDePasse);

return $pdo;
