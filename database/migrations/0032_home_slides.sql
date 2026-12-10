-- Carrousel de l'accueil : une ligne par image (légende, texte, lien, cadrage, ordre), modifiable depuis l'administration (Site web › Carrousel d'accueil).
-- L'image vient de la médiathèque (media_id) ou, pour les images livrées avec le site, d'un fichier de public/assets/img (asset_path).
CREATE TABLE cms_home_slides (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    body VARCHAR(300) NULL,
    link_url VARCHAR(255) NULL,
    alt VARCHAR(255) NULL,
    media_id BIGINT UNSIGNED NULL,
    asset_path VARCHAR(120) NULL,
    fit VARCHAR(10) NOT NULL DEFAULT 'cover',
    sort_order INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'brouillon',
    content_version INT UNSIGNED NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_chs_status (status, sort_order),
    KEY idx_chs_media (media_id),
    CONSTRAINT fk_chs_media FOREIGN KEY (media_id) REFERENCES cms_media (id),
    CONSTRAINT ck_chs_status CHECK (status IN ('brouillon', 'publie', 'archive')),
    CONSTRAINT ck_chs_fit CHECK (fit IN ('cover', 'contain')),
    CONSTRAINT ck_chs_image CHECK (media_id IS NOT NULL OR asset_path IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Images fournies par la Mutuelle (affiches et photos), publiées au départ ; descriptions à faire valider par la Mutuelle.
INSERT INTO cms_home_slides (title, alt, asset_path, fit, sort_order, status, published_at) VALUES
('Illustration : le livret maritime', 'Illustration d’un livret maritime ouvert, tamponné d’une ancre', '/assets/img/art/livret.svg', 'contain', 10, 'publie', UTC_TIMESTAMP()),
('Affiche : 50 postes d’embarquement', 'Affiche de la Mutuelle : « Urgent », 50 postes d’embarquement auprès d’un armement de pêche, avec la liste des documents exigés (livret maritime, carte nationale d’identité, CV) et les numéros à contacter pour candidater.', '/assets/img/home/affiche-embarquement-1100.jpg', 'contain', 20, 'publie', UTC_TIMESTAMP()),
('Affiche : « Urgent d’espoir ! »', 'Affiche de la Mutuelle : « Urgent d’espoir ! », message aux marins marchands et gens de mer annonçant les actions concrètes de leur Mutuelle, devant un navire porte-conteneurs.', '/assets/img/home/affiche-espoir-1100.jpg', 'contain', 30, 'publie', UTC_TIMESTAMP()),
('Photo : réunion', 'Photographie d’une réunion : un participant applaudit, assis entre deux autres personnes.', '/assets/img/home/reunion-applaudissements-1100.jpg', 'cover', 40, 'publie', UTC_TIMESTAMP()),
('Photo : réunion en salle', 'Photographie d’une salle de réunion : un orateur s’adresse à l’assistance, assise sur des chaises, qui applaudit.', '/assets/img/home/reunion-salle-1100.jpg', 'cover', 50, 'publie', UTC_TIMESTAMP()),
('Photo de groupe', 'Photographie de groupe : une quinzaine de personnes posent sur le perron d’un bâtiment.', '/assets/img/home/groupe-1-1100.jpg', 'cover', 60, 'publie', UTC_TIMESTAMP()),
('Photo de groupe', 'Autre photographie de groupe : des participants posent devant l’entrée d’un bâtiment.', '/assets/img/home/groupe-2-1100.jpg', 'cover', 70, 'publie', UTC_TIMESTAMP());
