-- Accueil (maquette du commanditaire) : chiffres et réseaux sociaux modifiables dans Réglages du site (en attente de validation comme les autres),
-- et la photo d'équipe du port en premier dans le carrousel. Les valeurs provisoires affichées sans validation sont dans le code (Site\Vitrine).
INSERT INTO settings (`group`, `key`, `value`, status) VALUES
    ('site', 'social_linkedin', NULL, 'non_configure'),
    ('site', 'social_youtube', NULL, 'non_configure'),
    ('site', 'social_instagram', NULL, 'non_configure'),
    ('site', 'stat_adherents', NULL, 'non_configure'),
    ('site', 'stat_beneficiaires', NULL, 'non_configure'),
    ('site', 'stat_partenaires', NULL, 'non_configure'),
    ('site', 'stat_anciennete', NULL, 'non_configure');
INSERT INTO cms_home_slides (title, alt, asset_path, fit, sort_order, status, published_at) VALUES
('Marins, gens de mer et personnel portuaire', 'Trois professionnels devant un porte-conteneurs : un capitaine en uniforme blanc, une employée casquée en combinaison marine et un employé casqué en tenue orange.', '/assets/img/home/equipe-1100.jpg', 'cover', 1, 'publie', UTC_TIMESTAMP());
