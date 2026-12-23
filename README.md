# Boggle en ligne : site web

Mini-site sécurisé, porte d'entrée du futur jeu de Boggle en ligne : création de compte, connexion,
déconnexion, récupération du mot de passe par e-mail, et une page « Mes parties » (fictive pour l'instant)
réservée aux joueurs connectés.

SAE du semestre 3, BUT Informatique, IUT Gustave Eiffel. Auteur : Piyush Bhatt.

PHP 8.2 sans framework, PostgreSQL via PDO.

## Organisation

```
sae-boggle-php/
├── README.md
├── Dockerfile              image PHP 8.2 et Apache pour la mise en ligne
├── .dockerignore           fichiers laissés hors de l'image
├── sql/01_structure.sql    tables de la base (à lancer une seule fois)
├── sql/migrations.sql      tables, index et colonne propres au site (à lancer après sql/01_structure.sql)
├── sql/02_droits_application.sql  compte du site et ses droits limités (à lancer après sql/migrations.sql)
├── scripts/purge.php       suppression des données échues (ligne de commande, hors du dossier public)
└── site/                   dossier public
    ├── index.php           page 1 : accueil
    ├── inscription.php, connexion.php, deconnexion.php
    ├── mot_de_passe_oublie.php, reinitialiser.php
    ├── espace.php          page 2 : mes parties (protégée)
    ├── nouvelle_partie.php page provisoire (protégée)
    ├── donnees_personnelles.php  information RGPD, liée depuis le pied de page
    ├── session.php         réglages de session et en-têtes, inclus en tête de chaque page
    ├── fonctions.php       fonctions communes (échappement, CSRF, configuration...)
    ├── verrouillage.php    limitation des tentatives
    ├── envoi_mail.php      envoi d'e-mails (SMTP avec PHPMailer en local, relais HTTPS en ligne)
    ├── db.php              connexion PDO
    ├── haut.php, bas.php   gabarit commun
    ├── assets/style.css
    ├── lib/phpmailer/      PHPMailer 7.5.0 (licence LGPL 2.1, voir lib/phpmailer/LICENSE)
    └── config.example.php  modèle de configuration, sans secret
```

## Installation locale

1. PHP 8.2 avec les extensions `pdo_pgsql`, `openssl` et `mbstring` (XAMPP convient).
2. PostgreSQL : créer une base vide, puis suivre « Mise en place de la base » ci-dessous.
3. Copier `site/config.example.php` en `site/config.local.php` (ignoré par Git) et le remplir.
   Pour la clé `SEL_APPLICATIF` : `php -r "echo bin2hex(random_bytes(32));"`.
   Le mot de passe SMTP est plutôt à mettre dans une variable d'environnement du poste.
4. Depuis la racine du dépôt : `php -S localhost:8000 -t site`, puis ouvrir http://localhost:8000.

## Mise en place de la base

Dans cet ordre, en local comme en ligne :

1. `sql/01_structure.sql`, **une seule fois**, sur une base vide : ce script supprime puis recrée les tables,
   donc le relancer ferait perdre des données.
2. `sql/migrations.sql` : ajoute les tables, les index et la colonne propres au site. Ce script peut être relancé sans erreur.
3. `sql/02_droits_application.sql` : crée le compte `boggle_app`, utilisé par le site à la place du compte propriétaire.
   Il a seulement `SELECT`, `INSERT`, `UPDATE` et `DELETE` sur `joueur`, `participation`, `reinit_mdp` et `php_tentatives`,
   plus l'usage des séquences.
   - Avant de lancer le script, remplacer le mot de passe d'exemple `A_REMPLACER` par un mot de passe long.
     Ne jamais l'écrire dans le dépôt.
   - La ligne `GRANT CONNECT ON DATABASE` contient le nom de la base (`neondb` sur Neon) : le remplacer par le nom
     de la base utilisée (en local, par exemple `sae_boggle`, celui de `config.example.php`).
   - Ensuite, mettre `boggle_app` dans `DB_USER` et ce mot de passe dans `DB_PASS` (`config.local.php` en local,
     variables d'environnement sur Render).
   - Si une table est recréée, elle perd ses droits : relancer les lignes `GRANT` du script, sans la ligne `CREATE ROLE`.

## Purge des données échues

Depuis la racine du dépôt :

```
php scripts/purge.php
```

Le script supprime les comptes sans connexion depuis 12 mois (avec leurs participations et leurs liens
de réinitialisation), les liens de réinitialisation expirés et les tentatives de plus d'une heure.
Il n'affiche que des nombres de lignes, jamais un pseudo ni une adresse.

Sur un hébergement gratuit, aucune tâche planifiée n'est garantie : le script se lance à la main,
ou par une tâche planifiée si l'hébergeur le permet (voir « Limites connues »).

## Configuration

Chaque valeur est lue d'abord dans une variable d'environnement (une variable vide compte comme absente),
puis dans `config.local.php`. En ligne, tout passe par les variables d'environnement de l'hébergeur ;
aucun secret n'est dans le dépôt.

| Nom | Rôle |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Connexion PostgreSQL (`DB_PORT` vide : 5432) |
| `DB_SSLMODE` | Facultatif ; `require` pour une base Neon |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` | Serveur d'envoi des e-mails (port 465 : SSL/TLS, sinon STARTTLS) |
| `MAIL_EXPEDITEUR` | Adresse d'expédition (envoi par SMTP) |
| `RELAY_API_KEY` | Clé personnelle du relais d'envoi. Vide : envoi par SMTP ; remplie : envoi par le relais |
| `BASE_URL` | Adresse du site, sans `/` final, pour construire le lien de réinitialisation |
| `SEL_APPLICATIF` | Clé secrète des empreintes HMAC (jetons, tentatives) |

## Déploiement

Le site est prévu pour Render (application) et Neon (base PostgreSQL).

1. **Base** : lancer les trois scripts SQL sur la base Neon, dans cet ordre : `01_structure.sql`, `migrations.sql`,
   `02_droits_application.sql` (voir « Mise en place de la base »).
2. **Application** : Render construit l'image à partir du `Dockerfile`. Seul le dossier `site/` est copié dans l'image ;
   `config.local.php`, `sql/` et `scripts/` n'y sont pas.
3. **Variables d'environnement** à définir chez l'hébergeur (rôle de chacune dans « Configuration ») :
   - base : `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSLMODE`.
     `DB_HOST` doit être l'hôte direct de Neon, sans `-pooler` dans le nom : la transaction de réinitialisation
     du mot de passe a échoué derrière le pooler de connexions, et fonctionne en connexion directe ;
   - site : `BASE_URL`, `SEL_APPLICATIF` ;
   - e-mails : `RELAY_API_KEY` (`SMTP_*` et `MAIL_EXPEDITEUR` ne servent qu'à l'envoi local).
4. **Purge** : le plan gratuit de Render n'a pas de tâche planifiée. Deux possibilités :
   - depuis un poste, définir dans le terminal les variables `DB_*` de la base en ligne, puis lancer `php scripts/purge.php`
     (sans ces variables, le script agit sur la base de `config.local.php`) ;
   - exécuter les requêtes équivalentes sur la base :

```sql
BEGIN;
DELETE FROM participation WHERE id_joueur IN (
    SELECT id_joueur FROM joueur WHERE derniere_connexion < now() - interval '12 months');
DELETE FROM joueur WHERE derniere_connexion < now() - interval '12 months';
COMMIT;
DELETE FROM reinit_mdp WHERE expire_le < now();
DELETE FROM php_tentatives WHERE cree_le < now() - interval '1 hour';
```

## Données personnelles

### Traitements

| Traitement | Finalité | Base légale | Durée de conservation |
| --- | --- | --- | --- |
| Comptes joueurs | Permettre la connexion et l'accès à l'espace joueur | Exécution du service demandé | 12 mois après la dernière connexion |
| Réinitialisation du mot de passe | Permettre de récupérer son compte | Exécution du service demandé | 1 heure (validité du lien) |
| Limitation des tentatives | Sécurité, protection contre la force brute | Intérêt légitime | 1 heure |
| Journaux d'accès du serveur | Sécurité, diagnostic | Intérêt légitime | Durée fixée par l'hébergeur (voir ses conditions) |

### Données collectées et justification

- `pseudo` : identifiant de connexion et nom affiché dans le jeu.
- `email` : envoi du lien de réinitialisation du mot de passe. Jamais affiché aux autres joueurs, jamais écrit dans les journaux.
- `mot_de_passe_hash` : authentification. Haché avec `password_hash()` (bcrypt), jamais réversible.
- `derniere_connexion` : point de départ des 12 mois de conservation.
- `reinit_mdp.jeton_hash` : empreinte HMAC du jeton envoyé par e-mail, avec ses dates de création, d'expiration et d'utilisation.
- `php_tentatives.cle_hash` : empreinte HMAC du pseudo ou de l'adresse IP, avec sa date.
- Cookie de session : traceur d'authentification, nécessaire au service, donc exempté de consentement.

Les colonnes `coordonnees` et `image_ref` de la table `joueur` ne sont pas remplies par ce site.
La colonne `cree_le` de la table `joueur` n'est pas utilisée par ce site : la base y met elle-même la date de création du compte.

### Données volontairement NON collectées

Nom, prénom, date de naissance, téléphone, adresse postale, adresse IP en clair :
aucune fonctionnalité du site n'en dépend. Aucun cookie publicitaire ni de mesure d'audience.

### Durées de conservation et leur application

- **Compte** : 12 mois après la dernière connexion, appliqué par `scripts/purge.php` (voir « Purge des données échues »).
- **Liens de réinitialisation** : valables 1 heure. Les liens expirés sont supprimés à chaque demande de réinitialisation
  qui n'est pas bloquée par la limite de 5 demandes par heure (réponse 429), et par `scripts/purge.php`.
- **Tentatives** : 1 heure. Purgées à chaque contrôle (connexion ou demande de réinitialisation non bloquée),
  et par `scripts/purge.php`.
- **Journaux d'accès** : durée fixée par l'hébergeur, voir ses conditions. Le site n'y écrit aucun mot de passe,
  jeton ni adresse e-mail ; le serveur web, lui, y note les adresses demandées (voir « Limites connues »).

### Hébergement

Trois sous-traitants différents :
- application PHP : Render, région Francfort (EU Central) ;
- base PostgreSQL : Neon, région AWS Europe Central 1 (Francfort) ;
- envoi des e-mails en ligne : relais d'envoi fourni pour le projet (tfressin.fr). L'adresse e-mail et le lien
  de réinitialisation y transitent pour envoyer le courriel de réinitialisation ; il ne les conserve pas en clair.

Render et Neon sont deux sociétés américaines : la région Francfort fixe le lieu des serveurs, pas le droit auquel
ces sociétés sont soumises.

En local, les e-mails de réinitialisation partent par SMTP. En ligne, ils partent par le relais d'envoi fourni pour le projet (tfressin.fr),
appelé en `https` avec une clé personnelle (variable d'environnement `RELAY_API_KEY`). Il n'écrit qu'aux adresses
universitaires. Le courriel peut mettre plusieurs minutes à arriver, et être classé dans les indésirables.
Les clés du relais expirent le 15 janvier 2027.
Durée de conservation des journaux de ces services : voir les conditions de chaque hébergeur.

### Droits des personnes

Toute demande d'accès, de rectification, d'effacement ou d'opposition est à adresser à piyush.bhatt@edu.univ-eiffel.fr.
En cas de désaccord, une réclamation peut être adressée à la CNIL.
Ces informations sont aussi sur la page `donnees_personnelles.php`, liée depuis le pied de page de chaque page,
et la finalité de l'adresse e-mail est rappelée sous le champ du formulaire d'inscription.

### En cas de violation de données

1. **Couper l'accès concerné** : changer le mot de passe du compte de base (`DB_PASS`) et le sel (`SEL_APPLICATIF`),
   régénérer la clé du relais (`RELAY_API_KEY`).
2. **Vérifier les journaux** de l'application et de la base, pour savoir quelles données et quels comptes sont touchés.
3. **Informer**, si un risque existe pour les personnes : la CNIL dans les 72 heures après la découverte,
   et les personnes concernées.

## Protections en place

- **Injection SQL** : toute requête contenant une donnée externe est une requête préparée PDO, préparée réellement
  côté serveur (`ATTR_EMULATE_PREPARES` à false). Les seules requêtes non préparées (`exec()`) n'ont aucune valeur venant du visiteur.
- **Droits sur la base** : le site se connecte avec `boggle_app`, un compte à droits limités qui ne peut pas modifier la structure
  (voir « Mise en place de la base », étape 3). Le propriétaire de la base ne sert qu'à lancer les scripts SQL.
- **Mots de passe** : `password_hash` (bcrypt), 12 caractères minimum avec au moins une lettre et un chiffre, 72 octets maximum.
- **XSS** : tout affichage passe par `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8) ; Content-Security-Policy restrictive.
- **CSRF** : jeton aléatoire par session, vérifié avec `hash_equals` sur chaque formulaire, y compris la déconnexion (POST seulement).
- **Session** : `use_strict_mode`, cookies seuls, cookie HttpOnly, SameSite=Lax, Secure en HTTPS ; nouvel identifiant à la connexion ;
  expiration après 30 minutes d'inactivité.
- **En-têtes HTTP** : `X-Content-Type-Options`, `X-Frame-Options`, `Content-Security-Policy` (avec `base-uri 'none'`), `Referrer-Policy`,
  `Permissions-Policy` (caméra, micro et position refusés), `Cache-Control: no-store` et, en HTTPS seulement,
  `Strict-Transport-Security` (HSTS, 180 jours, sans sous-domaines ni preload).
- **Énumération de comptes** : messages identiques à la connexion et à la demande de réinitialisation ;
  `password_verify` sur un hash factice quand le pseudo n'existe pas.
- **Force brute** : 5 échecs par pseudo ou 20 par IP en 15 minutes (réponse 429) ; 5 demandes de réinitialisation par IP et par heure ;
  au plus un e-mail de réinitialisation toutes les 5 minutes par compte. Une réinitialisation réussie remet à zéro les échecs du pseudo.
- **Réinitialisation** : jeton de 256 bits, seule son empreinte HMAC est en base, valable 1 heure, consommé une seule fois
  par une requête atomique.
- **Erreurs** : `display_errors` désactivé, détail dans `error_log` uniquement, message neutre à l'écran.
- **Entrées** : un champ reçu sous forme de tableau est traité comme vide. Le pseudo est filtré par liste blanche à l'inscription
  (à la connexion, seule sa longueur est vérifiée) ; le jeton de réinitialisation est filtré par liste blanche.

## Limites connues

- **Énumération d'e-mails à l'inscription** : avec un pseudo neuf, le message « déjà utilisé » indique que l'adresse est inscrite.
  Une vraie correction demande une confirmation de l'adresse par e-mail.
- **Temps de réponse de la réinitialisation** : quand le compte existe, l'envoi de l'e-mail rallonge la réponse d'une à quelques secondes.
- **Arrivée du courriel de réinitialisation** : en ligne, il peut mettre plusieurs minutes à arriver et être classé dans les indésirables.
- **Jeton dans les journaux d'accès** : le lien contient le jeton, que le serveur web note dans son journal d'accès
  (lien à usage unique, valable 1 heure).
- **Sessions ouvertes** : après une réinitialisation, les sessions déjà ouvertes sur d'autres appareils ne sont pas fermées.
- **Compteur par IP derrière un proxy** : le site n'utilise que `REMOTE_ADDR` (X-Forwarded-For est falsifiable). Derrière le proxy
  de Render, cette adresse est celle du proxy : le compteur par IP devient commun à tous les visiteurs, et 20 échecs bloqueraient
  la connexion de tout le monde pendant 15 minutes.
- **Blocage d'un compte par un tiers** : 5 échecs sur un pseudo le bloquent 15 minutes, même pour son vrai propriétaire.
- **Purge des comptes** : `scripts/purge.php` n'est pas lancé automatiquement ; sur l'hébergement gratuit, il faut le lancer
  à la main (ou par une tâche planifiée si l'hébergeur le permet). Les purges intégrées au site n'ont lieu qu'à l'occasion
  d'une connexion ou d'une demande de réinitialisation.
- **Suppression de compte** : pas de bouton dans le site ; le droit à l'effacement passe par le contact ci-dessus.
- **Données de jeu** : le JSONB `partie.donnees` garde l'`id_joueur` d'un compte supprimé. Ce numéro n'est plus
  rattaché à personne (une colonne identity ne réutilise jamais un numéro), mais il n'est pas effacé par `scripts/purge.php`.
