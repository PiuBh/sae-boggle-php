-- 02_droits_application.sql : compte utilisé par le site, avec des droits limités.
-- À lancer avec le propriétaire de la base, après 01_structure.sql et migrations.sql.
-- Si une table est recréée, elle perd ses droits : relancer les lignes GRANT, sans la ligne CREATE ROLE.
-- Remplacer A_REMPLACER par un mot de passe long avant de lancer ; ne jamais le mettre dans Git.
-- GRANT CONNECT ON DATABASE contient le nom de la base (neondb sur Neon) : le remplacer par celui de la base utilisée (par exemple sae_boggle en local).
-- Si le rôle existe déjà, passer cette ligne ; pour changer son mot de passe : ALTER ROLE boggle_app WITH PASSWORD '...';

CREATE ROLE boggle_app WITH LOGIN PASSWORD 'A_REMPLACER';

-- Seulement ce dont le site a besoin : pas de création, de suppression ni de modification de tables.
GRANT CONNECT ON DATABASE neondb TO boggle_app;
GRANT USAGE ON SCHEMA public TO boggle_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON joueur, participation, reinit_mdp, php_tentatives TO boggle_app;
GRANT USAGE ON ALL SEQUENCES IN SCHEMA public TO boggle_app;