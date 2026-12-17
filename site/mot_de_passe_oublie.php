<?php
// Demande de réinitialisation : envoie un lien à usage unique si l'adresse correspond à un compte.
require __DIR__ . '/session.php';
require __DIR__ . '/envoi_mail.php';
require __DIR__ . '/verrouillage.php';

$erreurs = [];
$message = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    // strtolower suffit : FILTER_VALIDATE_EMAIL refuse les adresses avec accents.
    $email = strtolower(lire_post('email'));

    if ($email === '' || strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse e-mail n'est pas valide.";
    } else {
        // Jeton calculé avant tout accès à la base : une config manquante donne la même erreur pour toutes les adresses.
        $jeton = bin2hex(random_bytes(32));
        $jetonHash = empreinte($jeton);

        // BASE_URL vient de la config et pas de $_SERVER['HTTP_HOST'], que le visiteur peut falsifier
        // pour faire envoyer un lien vers son propre site.
        // rtrim : avec un / final, le lien contiendrait « // ».
        $baseUrl = rtrim(lire_config('BASE_URL'), '/');

        $pdo = require __DIR__ . '/db.php';
        $bloque = false;

        try {
            if ($baseUrl === '') {
                // Sans adresse du site, le lien serait inutilisable : on n'enregistre rien et on n'envoie rien.
                error_log('mot_de_passe_oublie.php : BASE_URL absent de la configuration.');
            } elseif (reinit_bloquee($pdo)) {
                $bloque = true;
            } else {
                // Chaque demande compte, que l'adresse existe ou non : sinon le compteur révélerait les comptes.
                enregistrer_demande_reinit($pdo);

                // Un lien expiré ne sert plus : on ne le garde pas (RGPD, durée de conservation).
                $pdo->exec('DELETE FROM reinit_mdp WHERE expire_le < now()');

                $requete = $pdo->prepare('SELECT id_joueur FROM joueur WHERE lower(email) = :email');
                $requete->execute([':email' => $email]);
                $joueur = $requete->fetch();

                if ($joueur) {
                    // Pas de nouveau mail si un lien est parti il y a moins de 5 minutes :
                    // on ne peut pas inonder la boîte d'un joueur ni vider le quota d'envoi.
                    $requete = $pdo->prepare(
                        "SELECT 1 FROM reinit_mdp WHERE id_joueur = :id AND cree_le > now() - interval '5 minutes'"
                    );
                    $requete->execute([':id' => $joueur['id_joueur']]);
                    $lienRecent = $requete->fetch() !== false;

                    if (!$lienRecent) {
                        // Un seul lien valable à la fois par joueur.
                        $requete = $pdo->prepare('DELETE FROM reinit_mdp WHERE id_joueur = :id AND utilise_le IS NULL');
                        $requete->execute([':id' => $joueur['id_joueur']]);

                        // L'heure d'expiration est calculée par la base, comme la comparaison avec now() dans reinitialiser.php.
                        $requete = $pdo->prepare(
                            "INSERT INTO reinit_mdp (id_joueur, jeton_hash, expire_le)
                             VALUES (:id, :hash, now() + interval '1 hour')"
                        );
                        $requete->execute([':id' => $joueur['id_joueur'], ':hash' => $jetonHash]);

                        $lien = $baseUrl . '/reinitialiser.php?jeton=' . $jeton;
                        $texte = "Bonjour,\n\n"
                            . "Pour choisir un nouveau mot de passe sur Boggle en ligne, ouvrez ce lien "
                            . "(valable 1 heure, une seule fois) :\n"
                            . $lien . "\n\n"
                            . "Si vous n'avez rien demandé, ignorez ce message : votre mot de passe ne change pas.\n";

                        $envoye = envoyer_reinitialisation($email, $lien, 'Boggle : réinitialisation du mot de passe', $texte);

                        if (!$envoye) {
                            // Ce lien n'est jamais arrivé : on le supprime, sinon la règle des 5 minutes
                            // empêcherait le joueur de refaire une demande tout de suite.
                            try {
                                $requete = $pdo->prepare('DELETE FROM reinit_mdp WHERE jeton_hash = :hash');
                                $requete->execute([':hash' => $jetonHash]);
                                error_log('mot_de_passe_oublie.php : courriel non envoyé, lien supprimé.');
                            } catch (PDOException $e) {
                                error_log('mot_de_passe_oublie.php : courriel non envoyé, lien non supprimé (erreur SQL).');
                            }
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            error_log('mot_de_passe_oublie.php : erreur SQL ' . $e->getCode());
        }

        if ($bloque) {
            // La limite porte sur l'IP et pas sur l'adresse saisie : ce message ne dit rien sur les comptes.
            http_response_code(429);
            $erreurs[] = 'Trop de demandes depuis cette connexion. Réessayez plus tard.';
        } else {
            // Même message dans tous les cas (compte inconnu, lien récent, envoi raté, BASE_URL absent, erreur SQL) :
            // la page ne doit pas révéler quelles adresses ont un compte.
            $message = "Si cette adresse correspond à un compte, un e-mail vient d'être envoyé.";
            $email = '';
        }
    }
}

$titre_page = 'Mot de passe oublié';
require __DIR__ . '/haut.php';
?>
<h1>Mot de passe oublié</h1>

<?php if ($message !== ''): ?>
    <p class="succes"><?= e($message) ?></p>
<?php endif; ?>

<?php if (!empty($erreurs)): ?>
    <ul class="erreurs">
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= e($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<p>Indiquez l'adresse e-mail de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.</p>

<form class="formulaire" method="post" action="mot_de_passe_oublie.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <p>
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" maxlength="255" value="<?= e($email) ?>" autocomplete="email" required>
    </p>
    <p><button type="submit">Envoyer le lien</button></p>
</form>

<p><a href="connexion.php">Retour à la connexion</a></p>
<?php require __DIR__ . '/bas.php'; ?>
