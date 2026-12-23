-- Structure de la base : tables, index et vues. À lancer en premier, efface l'existant.

-- Ordre important : les vues d'abord, puis les tables qui en référencent d'autres
DROP VIEW IF EXISTS historique_parties;
DROP VIEW IF EXISTS joueur_public;
DROP TABLE IF EXISTS participation;
DROP TABLE IF EXISTS partie;
DROP TABLE IF EXISTS joueur;
DROP TABLE IF EXISTS version_dictionnaire;

CREATE TABLE joueur (
    id_joueur          INTEGER GENERATED ALWAYS AS IDENTITY,   -- attribué par PostgreSQL, un INSERT ne peut pas l'imposer
    pseudo             VARCHAR(30)  NOT NULL,
    mot_de_passe_hash  VARCHAR(255) NOT NULL,
    email              VARCHAR(255),
    coordonnees        TEXT,
    image_ref          VARCHAR(255),
    profil_public      BOOLEAN      NOT NULL DEFAULT FALSE,
    cree_le            TIMESTAMP    NOT NULL DEFAULT now(),
    CONSTRAINT pk_joueur        PRIMARY KEY (id_joueur),
    CONSTRAINT uq_joueur_pseudo UNIQUE (pseudo),
    CONSTRAINT uq_joueur_email  UNIQUE (email)   -- plusieurs joueurs sans email restent possibles (NULL)
);

CREATE TABLE version_dictionnaire (
    id_version   INTEGER GENERATED ALWAYS AS IDENTITY,
    nom          VARCHAR(50)  NOT NULL,
    langue       VARCHAR(5)   NOT NULL DEFAULT 'fr',
    fichier_ref  VARCHAR(255) NOT NULL,   -- .lex lu par le moteur C, gardé hors base
    ajoute_le    DATE         NOT NULL DEFAULT now(),
    CONSTRAINT pk_version_dictionnaire PRIMARY KEY (id_version),
    CONSTRAINT uq_version_nom          UNIQUE (nom)
);

CREATE TABLE partie (
    id_partie        INTEGER GENERATED ALWAYS AS IDENTITY,
    id_version       INTEGER      NOT NULL,
    nb_lignes        INTEGER      NOT NULL,
    nb_colonnes      INTEGER      NOT NULL,
    longueur_min     INTEGER      NOT NULL DEFAULT 3,
    politique_score  VARCHAR(30)  NOT NULL,     -- nom du barème, détaillé dans README.md
    etat             VARCHAR(20)  NOT NULL DEFAULT 'en_attente',
    date_debut       TIMESTAMP    NOT NULL DEFAULT now(),
    date_fin         TIMESTAMP,
    donnees          JSONB        NOT NULL DEFAULT '{}',   -- grille, tentatives, scores ; JSONB et pas JSON pour pouvoir l'indexer
    CONSTRAINT pk_partie          PRIMARY KEY (id_partie),
    CONSTRAINT fk_partie_version  FOREIGN KEY (id_version)
        REFERENCES version_dictionnaire (id_version),
    CONSTRAINT ck_partie_lignes   CHECK (nb_lignes > 0),
    CONSTRAINT ck_partie_colonnes CHECK (nb_colonnes > 0),
    CONSTRAINT ck_partie_longueur CHECK (longueur_min > 0),
    CONSTRAINT ck_partie_etat     CHECK (etat IN ('en_attente', 'en_cours', 'terminee', 'abandonnee')),
    CONSTRAINT ck_partie_dates    CHECK (date_fin IS NULL OR date_fin >= date_debut),
    CONSTRAINT ck_partie_fin      CHECK (       -- date de fin obligatoire si la partie est finie, interdite sinon
        (etat IN ('en_attente', 'en_cours') AND date_fin IS NULL)
        OR (etat IN ('terminee', 'abandonnee') AND date_fin IS NOT NULL))
);

-- GIN indexe le contenu du JSONB : un index classique ne verrait que la valeur entière
CREATE INDEX idx_partie_donnees ON partie USING gin (donnees);

-- Les joueurs inscrits sont ici et pas seulement dans le JSON : une clé étrangère ne peut pas viser l'intérieur d'un JSONB
CREATE TABLE participation (
    id_partie      INTEGER   NOT NULL,
    id_joueur      INTEGER   NOT NULL,
    heure_arrivee  TIMESTAMP NOT NULL DEFAULT now(),
    CONSTRAINT pk_participation        PRIMARY KEY (id_partie, id_joueur),
    CONSTRAINT fk_participation_partie FOREIGN KEY (id_partie)
        REFERENCES partie (id_partie) ON DELETE CASCADE,
    CONSTRAINT fk_participation_joueur FOREIGN KEY (id_joueur)
        REFERENCES joueur (id_joueur)   -- sans CASCADE : supprimer un joueur inscrit est refusé, l'historique reste
);

-- PostgreSQL n'indexe pas les clés étrangères tout seul.
-- participation.id_partie est déjà couverte : première colonne de la clé primaire.
CREATE INDEX idx_partie_version       ON partie (id_version);
CREATE INDEX idx_participation_joueur ON participation (id_joueur);

-- Ce que les autres joueurs peuvent voir : ni email, ni coordonnées, ni hash
CREATE VIEW joueur_public AS
SELECT id_joueur, pseudo, image_ref
FROM joueur
WHERE profil_public = TRUE;

-- Une ligne par joueur et par partie, score à NULL tant qu'il n'est pas calculé
CREATE VIEW historique_parties AS
SELECT pa.id_joueur,
       j.pseudo,
       p.id_partie,
       p.etat,
       p.date_debut,
       p.date_fin,
       p.nb_lignes,
       p.nb_colonnes,
       p.donnees -> 'grille' -> 'cases' AS grille,
       (s ->> 'score')::int             AS score
FROM participation pa
JOIN joueur j ON j.id_joueur = pa.id_joueur
JOIN partie p ON p.id_partie = pa.id_partie
LEFT JOIN jsonb_array_elements(p.donnees -> 'scores') AS s
       ON (s ->> 'id_joueur')::int = pa.id_joueur;
