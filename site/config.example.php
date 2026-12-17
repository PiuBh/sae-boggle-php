<?php
// Modèle de configuration, suivi par Git : il ne contient AUCUN vrai secret.
// Pour utiliser le site : copier ce fichier en config.local.php (ignoré par Git)
// puis y mettre les vraies valeurs. Une variable d'environnement du même nom passe avant (voir lire_config()).
// En ligne, on ne crée pas ce fichier : toutes les valeurs sont des variables d'environnement de l'hébergeur.
return [
    // Base PostgreSQL. Les anciennes clés hote, port, base, utilisateur, mot_de_passe sont encore acceptées.
    'DB_HOST'    => 'localhost',
    'DB_PORT'    => '5432',
    'DB_NAME'    => 'sae_boggle',
    'DB_USER'    => 'utilisateur_de_la_base',
    'DB_PASS'    => 'a_remplacer',
    // Vide en local ; 'require' pour Neon, qui n'accepte que les connexions chiffrées.
    'DB_SSLMODE' => '',

    // Envoi des e-mails. Le mot de passe SMTP est de préférence une variable d'environnement du poste.
    'SMTP_HOST'       => 'smtp.exemple.fr',
    'SMTP_PORT'       => '587',
    'SMTP_USER'       => 'prenom.nom@exemple.fr',
    'SMTP_PASS'       => 'a_remplacer',
    // Beaucoup de serveurs SMTP refusent un expéditeur différent du compte utilisé.
    'MAIL_EXPEDITEUR' => 'prenom.nom@exemple.fr',
    // Clé du relais d'envoi : vide en local (envoi par SMTP) ; en ligne, elle vient de la variable d'environnement du même nom.
    'RELAY_API_KEY'   => '',

    // Adresse du site, sans / final : sert à construire le lien envoyé par e-mail.
    'BASE_URL'        => 'http://localhost:8000',
    // Clé secrète pour les empreintes (jetons, tentatives). À générer : php -r "echo bin2hex(random_bytes(32));"
    'SEL_APPLICATIF'  => 'a_remplacer',
];
