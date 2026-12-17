<?php
// Limitation des tentatives : force brute sur la connexion, abus de la demande de réinitialisation.
// Les pseudos et IP ne sont jamais stockés en clair, seulement leur empreinte (RGPD).
require_once __DIR__ . '/fonctions.php';

const MAX_ECHECS_PSEUDO = 5;
const MAX_ECHECS_IP = 20;
const DUREE_CONNEXION = '15 minutes';
const MAX_DEMANDES_REINIT_IP = 5;
const DUREE_REINIT = '1 hour';

// REMOTE_ADDR vient de la connexion réseau : le visiteur ne peut pas le choisir, contrairement à
// l'en-tête X-Forwarded-For. Limite : derrière le proxy de Render, REMOTE_ADDR est l'adresse du proxy,
// la même pour beaucoup de visiteurs, donc le compteur par IP devient un compteur commun.
function adresse_ip()
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

// Aucune tentative n'est gardée plus d'une heure (la plus longue des deux fenêtres).
function purger_tentatives($pdo)
{
    // Pas de valeur venant du visiteur dans cette requête : rien à préparer.
    $pdo->exec("DELETE FROM php_tentatives WHERE cree_le < now() - interval '1 hour'");
}

function enregistrer_tentative($pdo, $type, $valeur)
{
    $requete = $pdo->prepare('INSERT INTO php_tentatives (type, cle_hash) VALUES (:type, :cle)');
    $requete->execute([':type' => $type, ':cle' => empreinte($valeur)]);
}

// $duree est une durée PostgreSQL ('15 minutes', '1 hour'), toujours écrite dans le code, jamais saisie.
function limite_atteinte($pdo, $type, $valeur, $max, $duree)
{
    $requete = $pdo->prepare(
        'SELECT count(*) FROM php_tentatives
         WHERE type = :type AND cle_hash = :cle AND cree_le > now() - CAST(:duree AS interval)'
    );
    $requete->execute([':type' => $type, ':cle' => empreinte($valeur), ':duree' => $duree]);
    return (int) $requete->fetchColumn() >= $max;
}

// La connexion ignore la casse du pseudo : le compteur aussi, sinon « Lea » et « LEA » auraient chacun 5 essais.
// strtolower suffit : les pseudos des comptes n'ont pas d'accent (liste blanche de l'inscription).
function cle_pseudo($pseudo)
{
    return strtolower($pseudo);
}

// Compte aussi les pseudos qui n'existent pas : un blocage réservé aux vrais comptes révélerait lesquels existent.
function connexion_bloquee($pdo, $pseudo)
{
    purger_tentatives($pdo);
    return limite_atteinte($pdo, 'connexion_pseudo', cle_pseudo($pseudo), MAX_ECHECS_PSEUDO, DUREE_CONNEXION)
        || limite_atteinte($pdo, 'connexion_ip', adresse_ip(), MAX_ECHECS_IP, DUREE_CONNEXION);
}

function enregistrer_echec_connexion($pdo, $pseudo)
{
    enregistrer_tentative($pdo, 'connexion_pseudo', cle_pseudo($pseudo));
    enregistrer_tentative($pdo, 'connexion_ip', adresse_ip());
}

// Après une connexion réussie, le joueur repart avec ses 5 essais. Les échecs de l'IP restent comptés.
function effacer_echecs_connexion($pdo, $pseudo)
{
    $requete = $pdo->prepare('DELETE FROM php_tentatives WHERE type = :type AND cle_hash = :cle');
    $requete->execute([':type' => 'connexion_pseudo', ':cle' => empreinte(cle_pseudo($pseudo))]);
}

function reinit_bloquee($pdo)
{
    purger_tentatives($pdo);
    return limite_atteinte($pdo, 'reinit_ip', adresse_ip(), MAX_DEMANDES_REINIT_IP, DUREE_REINIT);
}

function enregistrer_demande_reinit($pdo)
{
    enregistrer_tentative($pdo, 'reinit_ip', adresse_ip());
}
