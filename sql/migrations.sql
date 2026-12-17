-- Changements de base pour le site. Relançable sans erreur grâce à IF NOT EXISTS.

-- Le code compare les pseudos sans tenir compte de la casse : l'unicité en base doit faire pareil.
CREATE UNIQUE INDEX IF NOT EXISTS uq_joueur_pseudo_lower ON joueur (lower(pseudo));

-- Liens de réinitialisation du mot de passe. Seule l'empreinte du jeton est stockée :
-- le jeton en clair n'existe que dans l'e-mail envoyé au joueur.
CREATE TABLE IF NOT EXISTS reinit_mdp (
    id_reinit   INTEGER GENERATED ALWAYS AS IDENTITY,
    id_joueur   INTEGER     NOT NULL,
    jeton_hash  CHAR(64)    NOT NULL,              -- hash_hmac sha256 en hexadécimal
    expire_le   TIMESTAMPTZ NOT NULL,
    utilise_le  TIMESTAMPTZ,                       -- reste NULL tant que le lien n'a pas servi
    cree_le     TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT pk_reinit_mdp    PRIMARY KEY (id_reinit),
    CONSTRAINT uq_reinit_jeton  UNIQUE (jeton_hash),
    CONSTRAINT fk_reinit_joueur FOREIGN KEY (id_joueur)
        REFERENCES joueur (id_joueur) ON DELETE CASCADE   -- supprimer un joueur supprime ses liens
);

-- Les anciens liens d'un joueur sont supprimés par id_joueur à chaque nouvelle demande.
CREATE INDEX IF NOT EXISTS idx_reinit_joueur ON reinit_mdp (id_joueur);

-- Compteur d'échecs de connexion et de demandes de réinitialisation (limitation des tentatives).
-- Ni pseudo ni IP en clair (RGPD) : seulement leur empreinte HMAC. Les lignes de plus d'1 heure sont purgées par le site.
CREATE TABLE IF NOT EXISTS php_tentatives (
    id        INTEGER GENERATED ALWAYS AS IDENTITY,
    type      VARCHAR(20) NOT NULL,
    cle_hash  CHAR(64)    NOT NULL,                -- hash_hmac sha256 du pseudo ou de l'IP
    cree_le   TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT pk_php_tentatives PRIMARY KEY (id),
    CONSTRAINT ck_tentatives_type CHECK (type IN ('connexion_pseudo', 'connexion_ip', 'reinit_ip'))
);

-- Chaque contrôle compte les lignes d'un type et d'une clé sur une période : l'index suit cet ordre.
CREATE INDEX IF NOT EXISTS idx_tentatives_recherche ON php_tentatives (type, cle_hash, cree_le);

-- Colonne ajoutée à la table joueur : date de la dernière connexion,
-- point de départ des 12 mois de conservation d'un compte (scripts/purge.php).
-- Les comptes déjà présents reçoivent la date du jour où cette migration est lancée.
ALTER TABLE joueur ADD COLUMN IF NOT EXISTS derniere_connexion TIMESTAMPTZ NOT NULL DEFAULT now();
