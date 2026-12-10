-- L13 : sauvegardes, mise à jour et mode maintenance depuis l'administration (super administrateur technique seulement).
INSERT INTO permissions (name, label, module) VALUES ('system.manage', 'Sauvegardes, mise à jour et maintenance du système', 'system');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name = 'system.manage' WHERE r.name = 'super_admin';
