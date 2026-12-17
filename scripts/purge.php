<?php
// Supprime les données dont la durée de conservation est dépassée (README, « Données personnelles ») :
// - compte : 12 mois après la dernière connexion ;
// - lien de réinitialisation : dès qu'il a expiré (1 heure après sa création) ;
// - tentatives de connexion et de réinitialisation : 1 heure.
// À lancer depuis la racine du dépôt : php scripts/purge.php
// Ce fichier est hors du dossier site/ : le serveur web ne le sert pas.

$pdo = require __DIR__ . '/../site/db.php';

try {
    // Les deux suppressions de comptes réussissent ensemble ou pas du tout.
    $pdo->beginTransaction();

    // La clé étrangère participation -> joueur n'a pas de ON DELETE CASCADE (sql/01_structure.sql) :
    // sans cette ligne, un joueur qui a déjà joué ne pourrait pas être supprimé.
    $participations = $pdo->exec(
        "DELETE FROM participation WHERE id_joueur IN (
             SELECT id_joueur FROM joueur WHERE derniere_connexion < now() - interval '12 months')"
    );

    // Les liens de réinitialisation de ces joueurs partent avec eux (ON DELETE CASCADE sur reinit_mdp).
    $joueurs = $pdo->exec("DELETE FROM joueur WHERE derniere_connexion < now() - interval '12 months'");

    $pdo->commit();

    $liens = $pdo->exec('DELETE FROM reinit_mdp WHERE expire_le < now()');
    $tentatives = $pdo->exec("DELETE FROM php_tentatives WHERE cree_le < now() - interval '1 hour'");
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('purge.php : erreur SQL ' . $e->getCode());
    echo "Purge interrompue : erreur SQL (détail dans le journal).\n";
    exit(1);
}

// Seulement des nombres : jamais un pseudo ni une adresse.
echo "Comptes supprimés : $joueurs\n";
echo "Participations supprimées : $participations\n";
echo "Liens de réinitialisation expirés supprimés : $liens\n";
echo "Tentatives de plus d'une heure supprimées : $tentatives\n";
