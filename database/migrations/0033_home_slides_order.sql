-- Accueil : la photo de groupe passe en premier (le bandeau d'accueil s'ouvre sur une photo de la Mutuelle ; le livret reste dans le carrousel).
UPDATE cms_home_slides SET sort_order = 5 WHERE asset_path = '/assets/img/home/groupe-1-1100.jpg' AND sort_order = 60;
