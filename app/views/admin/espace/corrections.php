<?php declare(strict_types=1); /** @var list<array> $rows */
$columns = [
    ['name', 'Adhérent', 'left', false, static fn (array $r): string => '<a href="/admin/espace/corrections/' . e((string) $r['id']) . '"><strong>' . e($r['last_name'] . ' ' . $r['first_names']) . '</strong> <span>' . e($r['member_number']) . '</span></a>'],
    ['created_at', 'Demandée le', 'left', false, static fn (array $r): string => e(date_fr($r['created_at']))],
];
?>
<?= ui('page-header', ['title' => 'Demandes de correction', 'subtitle' => 'Corrections de fiche demandées par les adhérents de votre périmètre, les plus anciennes d\'abord.']) ?>
<?= ui('table', ['caption' => 'Demandes de correction en attente', 'columns' => $columns, 'rows' => $rows,
    'empty' => ['title' => 'Aucune demande en attente.', 'message' => 'Les nouvelles demandes apparaîtront ici.']]) ?>
