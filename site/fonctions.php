<?php
// Fonctions communes à toutes les pages (incluses par session.php).

// À utiliser pour toute donnée affichée dans la page, sinon un <script> saisi par un joueur s'exécuterait.
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Un champ envoyé sous forme de tableau (pseudo[]=x) ferait planter trim() : on le traite comme vide.
function lire_post($cle)
{
    if (!isset($_POST[$cle]) || !is_string($_POST[$cle])) {
        return '';
    }
    return trim($_POST[$cle]);
}

// Comme lire_post(), mais sans trim : les espaces font partie du mot de passe.
function lire_mdp($cle)
{
    if (!isset($_POST[$cle]) || !is_string($_POST[$cle])) {
        return '';
    }
    return $_POST[$cle];
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// À appeler au début de chaque traitement POST : un formulaire posté depuis un autre site n'a pas le jeton.
function verifier_csrf()
{
    $attendu = $_SESSION['csrf'] ?? '';
    $recu = $_POST['csrf'] ?? '';
    // hash_equals compare en temps constant ; is_string évite qu'il plante sur csrf[]=x.
    if ($attendu === '' || !is_string($recu) || !hash_equals($attendu, $recu)) {
        http_response_code(403);
        exit('Requête refusée. Rechargez la page et réessayez.');
    }
}

function exiger_connexion()
{
    if (!isset($_SESSION['id_joueur'])) {
        header('Location: connexion.php');
        exit;
    }
}

function envoyer_en_tetes_securite()
{
    // Le navigateur ne doit pas deviner le type d'un fichier (un texte pris pour du script).
    header('X-Content-Type-Options: nosniff');
    // Interdit d'afficher le site dans un cadre d'un autre site (clickjacking).
    header('X-Frame-Options: DENY');
    // Seules nos propres ressources sont chargées : un script injecté venant d'ailleurs est bloqué.
    // base-uri : une balise <base> injectée ne peut pas détourner les liens relatifs vers un autre site.
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    // L'adresse de la page (qui contiendra un jeton de réinitialisation) n'est pas transmise aux autres sites.
    header('Referrer-Policy: no-referrer');
    // Le site n'utilise ni caméra, ni micro, ni position : un script injecté ne pourra pas les demander.
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // Les pages contiennent des formulaires, et celle de réinitialisation a un jeton dans son adresse :
    // ni le navigateur ni un proxy ne doit en garder une copie.
    header('Cache-Control: no-store');

    // Même test que dans session.php : derrière le proxy de Render, seul X-Forwarded-Proto indique le HTTPS.
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if ($https) {
        // Pendant 180 jours, le navigateur n'ouvre plus le site qu'en HTTPS. Pas en local, où le site est en HTTP.
        // Sans includeSubDomains ni preload : onrender.com est partagé avec d'autres sites, on ne décide que pour le nôtre.
        header('Strict-Transport-Security: max-age=15552000');
    }
}

// Renvoie '' si le mot de passe est accepté, sinon le message d'erreur à afficher.
function erreur_mot_de_passe($mdp, $confirmation)
{
    if ($mdp === '') {
        return 'Le mot de passe est obligatoire.';
    }
    // mb_strlen compte les caractères : avec strlen, un « é » compterait pour 2.
    if (mb_strlen($mdp, 'UTF-8') < 12) {
        return 'Le mot de passe doit faire au moins 12 caractères.';
    }
    // Une lettre et un chiffre : 12 chiffres seuls seraient trop faciles à deviner.
    if (!preg_match('/[A-Za-z]/', $mdp) || !preg_match('/[0-9]/', $mdp)) {
        return 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
    }
    // bcrypt ignore ce qui dépasse 72 octets : on refuse plutôt que de tronquer sans le dire.
    if (strlen($mdp) > 72) {
        return 'Le mot de passe est trop long (72 octets maximum).';
    }
    if ($mdp !== $confirmation) {
        return 'La confirmation ne correspond pas au mot de passe.';
    }
    return '';
}

// En ligne, les secrets sont dans les variables d'environnement de l'hébergeur ;
// en local, on se rabat sur config.local.php. Ne jamais afficher ni journaliser la valeur renvoyée.
function lire_config($cle)
{
    $valeur = getenv($cle);
    // Une variable définie mais vide compte comme absente : on passe à config.local.php.
    if ($valeur !== false && $valeur !== '') {
        return $valeur;
    }
    $fichier = __DIR__ . '/config.local.php';
    if (!is_readable($fichier)) {
        return '';
    }
    $config = require $fichier;
    return $config[$cle] ?? '';
}

// Comme lire_config(), mais essaie une seconde clé si la première est vide
// (les anciens config.local.php utilisent des noms en français).
function lire_config_secours($cle, $cleSecours)
{
    $valeur = lire_config($cle);
    if ($valeur === '') {
        $valeur = lire_config($cleSecours);
    }
    return $valeur;
}

// Empreinte HMAC d'une valeur (jeton de réinitialisation, pseudo ou IP des tentatives) : c'est elle
// qu'on stocke en base, jamais la valeur. Sans la clé secrète, lire la table ne permet ni de
// retrouver la valeur ni d'en fabriquer une valable.
function empreinte($valeur)
{
    $cle = lire_config('SEL_APPLICATIF');
    if ($cle === '') {
        error_log('fonctions.php : SEL_APPLICATIF absent de la configuration.');
        http_response_code(500);
        exit('Service momentanément indisponible.');
    }
    return hash_hmac('sha256', $valeur, $cle);
}
