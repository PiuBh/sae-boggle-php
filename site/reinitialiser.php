<?php
// Choix d'un nouveau mot de passe depuis le lien reçu par e-mail. Le lien ne sert qu'une fois.
require __DIR__ . '/session.php';
require __DIR__ . '/verrouillage.php';

$erreurs = [];
$succes = false;
$lienValide = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    // En POST, le jeton revient par le champ caché du formulaire.
    $jeton = lire_post('jeton');
} else {
    // is_string : jeton[]=x dans l'URL ferait planter preg_match.
    $jeton = (isset($_GET['jeton']) && is_string($_GET['jeton'])) ? $_GET['jeton'] : '';
}

// Liste blanche : bin2hex(random_bytes(32)) donne exactement 64 caractères hexadécimaux.
if (preg_match('/^[0-9a-f]{64}\z/', $jeton)) {
    $jetonHash = empreinte($jeton);
    $pdo = require __DIR__ . '/db.php';

    try {
        $requete = $pdo->prepare(
            'SELECT 1 FROM reinit_mdp WHERE jeton_hash = :hash AND utilise_le IS NULL AND expire_le > now()'
        );
        $requete->execute([':hash' => $jetonHash]);
        $lienValide = $requete->fetch() !== false;

        if ($lienValide && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $mdp = lire_mdp('mot_de_passe');
            $confirmation = lire_mdp('confirmation');
            $erreurMdp = erreur_mot_de_passe($mdp, $confirmation);

            if ($erreurMdp !== '') {
                // Le jeton n'est pas consommé : le joueur peut corriger sa saisie.
                $erreurs[] = $erreurMdp;
            } else {
                // Les deux mises à jour réussissent ensemble ou pas du tout,
                // sinon le lien serait grillé sans que le mot de passe ait changé.
                $pdo->beginTransaction();

                // Vérifier et consommer en une seule requête : deux envois simultanés ne peuvent pas utiliser le même lien.
                $requete = $pdo->prepare(
                    'UPDATE reinit_mdp SET utilise_le = now()
                     WHERE jeton_hash = :hash AND utilise_le IS NULL AND expire_le > now()
                     RETURNING id_joueur'
                );
                $requete->execute([':hash' => $jetonHash]);
                $reinit = $requete->fetch();

                if ($reinit) {
                    $requete = $pdo->prepare('UPDATE joueur SET mot_de_passe_hash = :hash WHERE id_joueur = :id');
                    $requete->execute([
                        ':hash' => password_hash($mdp, PASSWORD_DEFAULT),
                        ':id'   => $reinit['id_joueur'],
                    ]);
                    $pdo->commit();
                    $succes = true;

                    // Le joueur a peut-être été bloqué par ses échecs avant de demander ce lien :
                    // on remet son compteur à zéro pour qu'il puisse se connecter tout de suite.
                    // Bloc try séparé : le mot de passe est déjà changé, une erreur ici ne doit pas l'annuler.
                    try {
                        $requete = $pdo->prepare('SELECT pseudo FROM joueur WHERE id_joueur = :id');
                        $requete->execute([':id' => $reinit['id_joueur']]);
                        $joueur = $requete->fetch();
                        if ($joueur) {
                            effacer_echecs_connexion($pdo, $joueur['pseudo']);
                        }
                    } catch (PDOException $e) {
                        error_log('reinitialiser.php : échecs non effacés, erreur SQL ' . $e->getCode());
                    }
                } else {
                    // Le lien a servi ou a expiré entre l'affichage du formulaire et l'envoi.
                    $pdo->rollBack();
                    $lienValide = false;
                }
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('reinitialiser.php : erreur SQL ' . $e->getCode());
        $erreurs[] = 'Une erreur est survenue, merci de réessayer plus tard.';
    }
}

if (!$succes && !$lienValide && empty($erreurs)) {
    $erreurs[] = 'Lien invalide ou expiré.';
}

$titre_page = 'Nouveau mot de passe';
require __DIR__ . '/haut.php';
?>
<h1>Nouveau mot de passe</h1>

<?php if ($succes): ?>
    <p class="succes">Mot de passe modifié. Vous pouvez maintenant vous <a href="connexion.php">connecter</a>.</p>
<?php endif; ?>

<?php if (!empty($erreurs)): ?>
    <ul class="erreurs">
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= e($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if (!$succes && $lienValide): ?>
    <form class="formulaire" method="post" action="reinitialiser.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
        <p>
            <label for="mot_de_passe">Nouveau mot de passe (12 caractères minimum, avec une lettre et un chiffre)</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" required>
        </p>
        <p>
            <label for="confirmation">Confirmer le mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" required>
        </p>
        <p><button type="submit">Changer le mot de passe</button></p>
    </form>
<?php elseif (!$succes): ?>
    <p><a href="mot_de_passe_oublie.php">Demander un nouveau lien</a></p>
<?php endif; ?>
<?php require __DIR__ . '/bas.php'; ?>
