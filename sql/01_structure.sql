-- 01_structure.sql : structure de la base du site (PostgreSQL)
-- Attention : les quatre premières instructions suppriment les tables existantes et leurs données.
-- À lancer une seule fois sur une base vide, avant migrations.sql. Fichier à enregistrer en UTF-8.

-- ============================================================
-- Création des tables
-- ============================================================

DROP TABLE IF EXISTS participation;
DROP TABLE IF EXISTS partie;
DROP TABLE IF EXISTS joueur;
DROP TABLE IF EXISTS version_dictionnaire;

CREATE TABLE joueur (
    id_joueur          INTEGER GENERATED ALWAYS AS IDENTITY,
    pseudo             VARCHAR(30)  NOT NULL,
    mot_de_passe_hash  VARCHAR(255) NOT NULL,   -- seul le hash est stocké, jamais le mot de passe
    email              VARCHAR(255),
    coordonnees        TEXT,
    image_ref          VARCHAR(255),            -- chemin ou nom du fichier image, pas l'image
    profil_public      BOOLEAN      NOT NULL DEFAULT FALSE,
    cree_le            TIMESTAMP    NOT NULL DEFAULT now(),
    CONSTRAINT pk_joueur        PRIMARY KEY (id_joueur),
    CONSTRAINT uq_joueur_pseudo UNIQUE (pseudo),
    CONSTRAINT uq_joueur_email  UNIQUE (email)
);

CREATE TABLE version_dictionnaire (
    id_version   INTEGER GENERATED ALWAYS AS IDENTITY,
    nom          VARCHAR(50)  NOT NULL,
    langue       VARCHAR(5)   NOT NULL DEFAULT 'fr',
    fichier_ref  VARCHAR(255) NOT NULL,         -- dictionnaire binaire (.lex) lu par le moteur ; le fichier reste hors base
    ajoute_le    DATE         NOT NULL DEFAULT now(),
    CONSTRAINT pk_version_dictionnaire PRIMARY KEY (id_version),
    CONSTRAINT uq_version_nom          UNIQUE (nom)
);

CREATE TABLE partie (
    id_partie        INTEGER GENERATED ALWAYS AS IDENTITY,
    id_version       INTEGER      NOT NULL,     -- version du dictionnaire utilisée par cette partie
    nb_lignes        INTEGER      NOT NULL,
    nb_colonnes      INTEGER      NOT NULL,
    longueur_min     INTEGER      NOT NULL DEFAULT 3,
    politique_score  VARCHAR(30)  NOT NULL,
    etat             VARCHAR(20)  NOT NULL DEFAULT 'en_attente',
    date_debut       TIMESTAMP    NOT NULL DEFAULT now(),
    date_fin         TIMESTAMP,                 -- reste NULL tant que la partie n'est pas finie
    donnees          JSONB        NOT NULL DEFAULT '{}',   -- grille, tentatives, scores
    CONSTRAINT pk_partie          PRIMARY KEY (id_partie),
    CONSTRAINT fk_partie_version  FOREIGN KEY (id_version)
        REFERENCES version_dictionnaire (id_version),
    CONSTRAINT ck_partie_lignes   CHECK (nb_lignes > 0),
    CONSTRAINT ck_partie_colonnes CHECK (nb_colonnes > 0),
    CONSTRAINT ck_partie_longueur CHECK (longueur_min > 0),
    CONSTRAINT ck_partie_etat     CHECK (etat IN ('en_attente', 'en_cours', 'terminee', 'abandonnee')),
    CONSTRAINT ck_partie_dates    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);

-- Index GIN : accélère les recherches dans le JSONB avec l'opérateur @>
-- (par exemple « les parties qui contiennent un mot hors_grille »).
CREATE INDEX idx_partie_donnees ON partie USING gin (donnees);

CREATE TABLE participation (
    id_partie      INTEGER   NOT NULL,
    id_joueur      INTEGER   NOT NULL,
    heure_arrivee  TIMESTAMP NOT NULL DEFAULT now(),
    CONSTRAINT pk_participation        PRIMARY KEY (id_partie, id_joueur),   -- un joueur ne peut s'inscrire qu'une fois par partie
    CONSTRAINT fk_participation_partie FOREIGN KEY (id_partie)
        REFERENCES partie (id_partie) ON DELETE CASCADE,                     -- supprimer une partie supprime ses inscriptions
    CONSTRAINT fk_participation_joueur FOREIGN KEY (id_joueur)
        REFERENCES joueur (id_joueur)
);
