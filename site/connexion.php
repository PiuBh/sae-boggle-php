<?php
// Page de connexion : formulaire et traitement dans le même fichier.
require __DIR__ . '/session.php';
require __DIR__ . '/verrouillage.php';

// Hash bcrypt d'une chaîne aléatoire oubliée : sert seulement quand le pseudo n'existe pas (voir plus bas).
const HASH_FACTICE = '$2y$10$mkSvek.kq7GHCBph6.dxBe4pzIw/JtAbq1xQwoffefOHDINnnJWqG';

$erreurs = [];
$pseudo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $pseudo = lire_post('pseudo');
    // Le mot de passe n'est pas rogné et n'est jamais réaffiché.
    $mdp = lire_mdp('mot_de_passe');

    if ($pseudo === '' || $mdp === '' || strlen($pseudo) > 30 || strlen($mdp) > 72) {
        $erreurs[] = 'Pseudo ou mot de passe incorrect.';
    } else {
        $pdo = require __DIR__ . '/db.php';

        try {
            if (connexion_bloquee($pdo, $pseudo)) {
                // Limite vérifiée avant le mot de passe : sinon la force brute continuerait derrière le message.
                // Le blocage n'est pas compté comme un échec, pour ne pas le prolonger.
                http_response_code(429);
                $erreurs[] = 'Trop de tentatives. Réessayez dans quelques minutes.';
            } else {
                $requete = $pdo->prepare(
                    'SELECT id_joueur, pseudo, mot_de_passe_hash FROM joueur WHERE lower(pseudo) = lower(:pseudo)'
                );
                $requete->execute([':pseudo' => $pseudo]);
                $joueur = $requete->fetch();

                // password_verify est volontairement lent : on l'appelle aussi pour un pseudo inconnu,
                // sinon la réponse plus rapide révélerait quels pseudos existent.
                $hash = $joueur ? $joueur['mot_de_passe_hash'] : HASH_FACTICE;
                $mdpCorrect = password_verify($mdp, $hash);

                if ($joueur && $mdpCorrect) {
                    effacer_echecs_connexion($pdo, $pseudo);
                    // Point de départ des 12 mois de conservation du compte (scripts/purge.php).
                    $requete = $pdo->prepare('UPDATE joueur SET derniere_connexion = now() WHERE id_joueur = :id');
                    $requete->execute([':id' => $joueur['id_joueur']]);
                    // Nouvel identifiant de session après connexion (contre la fixation de session).
                    session_regenerate_id(true);
                    // Nouveau jeton CSRF : celui d'avant la connexion ne doit plus servir.
                    unset($_SESSION['csrf']);
                    $_SESSION['id_joueur'] = $joueur['id_joueur'];
                    $_SESSION['pseudo'] = $joueur['pseudo'];
                    header('Location: espace.php');
                    exit;
                }
                enregistrer_echec_connexion($pdo, $pseudo);
                // Même message dans les deux cas, pour ne pas dire si c'est le pseudo ou le mot de passe qui est faux.
                $erreurs[] = 'Pseudo ou mot de passe incorrect.';
            }
        } catch (PDOException $e) {
            error_log('connexion.php : erreur SQL ' . $e->getCode());
            $erreurs[] = 'Une erreur est survenue, merci de réessayer plus tard.';
        }
    }
}

$titre_page = 'Connexion';
require __DIR__ . '/haut.php';
?>
<h1>Se connecter</h1>

<?php if (!empty($erreurs)): ?>
    <ul class="erreurs">
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= e($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form class="formulaire" method="post" action="connexion.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <p>
        <label for="pseudo">Pseudo</label>
        <input type="text" id="pseudo" name="pseudo" maxlength="30" value="<?= e($pseudo) ?>" autocomplete="username" required>
    </p>
    <p>
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
    </p>
    <p><button type="submit">Connexion</button></p>
</form>

<p><a href="mot_de_passe_oublie.php">Mot de passe oublié ?</a></p>
<p>Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
<?php require __DIR__ . '/bas.php'; ?>
