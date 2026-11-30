<?php declare(strict_types=1);
/** @var list<array> $backups @var list<string> $pending @var bool $maintenance @var bool $passphraseSet @var string $csrfToken */
$tok = '<input type="hidden" name="_csrf" value="' . e($csrfToken) . '">';
$form = static fn (string $action, string $label, string $variant = 'primary', string $extra = ''): string => '<form method="post" action="' . e($action) . '">' . $tok . $extra
    . ui('button', ['label' => $label, 'type' => 'submit', 'variant' => $variant]) . '</form>';
?>
<?= ui('page-header', ['title' => 'Système', 'subtitle' => 'Sauvegardes, mise à jour et mode maintenance.']) ?>
<?= ui('panel', ['title' => 'Sauvegardes chiffrées'],
    ($passphraseSet ? '' : ui('alert', ['kind' => 'warn', 'message' => 'BACKUP_PASSPHRASE (16 caractères au moins) n\'est pas renseignée dans le fichier .env : aucune sauvegarde ne peut être créée.']))
    . '<p>Une sauvegarde contient la base de données (fichier « .sql.enc ») et les pièces déposées avec la médiathèque (fichier « .files.enc »). Les fichiers sont chiffrés : conservez la phrase secrète <strong>ailleurs que sur ce serveur</strong>, sans elle aucune restauration n\'est possible. Une sauvegarde automatique est faite chaque nuit par la tâche planifiée ; les 7 dernières sont gardées. Téléchargez-les régulièrement et gardez-les hors du serveur.</p>'
    . ($passphraseSet ? $form('/admin/systeme/sauvegarde', 'Lancer une sauvegarde maintenant') : '')
    . ui('table', ['caption' => 'Sauvegardes disponibles', 'rows' => $backups, 'columns' => [
        ['name', 'Fichier', 'left', false, static fn (array $b): string => '<a href="/admin/systeme/sauvegardes/' . e($b['name']) . '">' . e($b['name']) . '</a>'],
        ['size', 'Taille', 'right', false, static fn (array $b): string => e(number_format($b['size'] / 1048576, 2, ',', ' ')) . ' Mo'],
        ['at', 'Créée le', 'left', false, static fn (array $b): string => e(date('d/m/Y H:i', $b['at']))],
    ], 'empty' => ['title' => 'Aucune sauvegarde.', 'message' => 'Lancez-en une ou attendez la tâche planifiée.']])) ?>
<?= ui('panel', ['title' => 'Mise à jour'],
    $pending === [] ? '<p>La base de données est à jour : aucune migration en attente.</p>'
    : '<p><strong>' . count($pending) . ' migration(s) en attente :</strong></p><ul>' . implode('', array_map(static fn (string $m): string => '<li>' . e($m) . '</li>', $pending)) . '</ul>'
        . '<p>Faites une <strong>sauvegarde avant</strong> : une migration ne s\'annule pas.</p>' . $form('/admin/systeme/migrations', 'Appliquer les migrations')) ?>
<?= ui('panel', ['title' => 'Mode maintenance'],
    '<p>' . ($maintenance ? 'Le mode maintenance est <strong>activé</strong> : le site public et l\'Espace adhérent affichent une page d\'attente.' : 'Le site fonctionne normalement.')
    . ' L\'administration reste accessible dans les deux cas.</p>'
    . ($maintenance ? $form('/admin/systeme/maintenance', 'Désactiver la maintenance', 'secondary', '<input type="hidden" name="etat" value="off">')
        : $form('/admin/systeme/maintenance', 'Activer la maintenance', 'secondary', '<input type="hidden" name="etat" value="on">'))) ?>
