<?php
// Page d'inscription : formulaire et traitement dans le même fichier.
require __DIR__ . '/session.php';

$erreurs = [];
$succes = false;
$pseudo = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $pseudo = lire_post('pseudo');
    // strtolower suffit : FILTER_VALIDATE_EMAIL refuse les adresses avec accents.
    $email = strtolower(lire_post('email'));
    $mdp = lire_mdp('mot_de_passe');
    $confirmation = lire_mdp('confirmation');

    // Validation côté serveur : le formulaire du navigateur peut être contourné.
    if ($pseudo === '') {
        $erreurs[] = 'Le pseudo est obligatoire.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{3,30}\z/', $pseudo)) {
        // Liste blanche ; \z = vraie fin de chaîne ($ accepterait un retour à la ligne final). 30 = taille de la colonne.
        $erreurs[] = 'Pseudo : 3 à 30 caractères, lettres, chiffres, _ et - uniquement.';
    }

    if ($email === '') {
        $erreurs[] = "L'adresse e-mail est obligatoire.";
    } elseif (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse e-mail n'est pas valide.";
    }

    $erreurMdp = erreur_mot_de_passe($mdp, $confirmation);
    if ($erreurMdp !== '') {
        $erreurs[] = $erreurMdp;
    }

    if (empty($erreurs)) {
        $pdo = require __DIR__ . '/db.php';

        try {
            // lower() : « Lea » et « lea » sont considérés comme le même pseudo.
            $requete = $pdo->prepare(
                'SELECT 1 FROM joueur WHERE lower(pseudo) = lower(:pseudo) OR lower(email) = :email'
            );
            $requete->execute([':pseudo' => $pseudo, ':email' => $email]);

            if ($requete->fetch()) {
                // Un seul message pour les deux cas : on ne confirme pas qu'une adresse précise est inscrite.
                $erreurs[] = 'Ce pseudo ou cette adresse e-mail est déjà utilisé.';
            } else {
                $hash = password_hash($mdp, PASSWORD_DEFAULT);

                $requete = $pdo->prepare(
                    'INSERT INTO joueur (pseudo, mot_de_passe_hash, email)
                     VALUES (:pseudo, :hash, :email)'
                );
                $requete->execute([
                    ':pseudo' => $pseudo,
                    ':hash'   => $hash,
                    ':email'  => $email,
                ]);
                $succes = true;
                $pseudo = '';
                $email = '';
            }
        } catch (PDOException $e) {
            // 23505 = violation d'unicité : deux inscriptions simultanées ont passé la vérification,
            // les contraintes UNIQUE de la base servent de dernier garde-fou.
            if ($e->getCode() === '23505') {
                $erreurs[] = 'Ce pseudo ou cette adresse e-mail est déjà utilisé.';
            } else {
                // Jamais le détail à l'écran, et jamais le mot de passe dans le journal.
                error_log('inscription.php : erreur SQL ' . $e->getCode());
                $erreurs[] = 'Une erreur est survenue, merci de réessayer plus tard.';
            }
        }
    }
}

$titre_page = 'Inscription';
require __DIR__ . '/haut.php';
?>
<h1>Créer un compte</h1>

<?php if ($succes): ?>
    <p class="succes">Compte créé. Vous pouvez maintenant vous <a href="connexion.php">connecter</a>.</p>
<?php endif; ?>

<?php if (!empty($erreurs)): ?>
    <ul class="erreurs">
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= e($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form class="formulaire" method="post" action="inscription.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <p>
        <label for="pseudo">Pseudo (3 à 30 caractères)</label>
        <input type="text" id="pseudo" name="pseudo" maxlength="30" value="<?= e($pseudo) ?>" autocomplete="username" required>
    </p>
    <p>
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" maxlength="255" value="<?= e($email) ?>" autocomplete="email" aria-describedby="email-finalite" required>
        <span class="aide" id="email-finalite">Votre adresse sert uniquement à créer votre compte et à récupérer votre mot de passe.</span>
    </p>
    <p>
        <label for="mot_de_passe">Mot de passe (12 caractères minimum, avec une lettre et un chiffre)</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" required>
    </p>
    <p>
        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" required>
    </p>
    <p><button type="submit">Créer mon compte</button></p>
</form>

<p>Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
<?php require __DIR__ . '/bas.php'; ?>
