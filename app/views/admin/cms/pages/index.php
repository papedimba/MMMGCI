<?php declare(strict_types=1);
/** @var list<array<string,mixed>> $rows @var string $csrfToken @var callable $can */
$base = '/admin/site/pages';
$kinds = ['brouillon' => 'neutral', 'en_relecture' => 'warn', 'publie' => 'ok', 'programme' => 'info', 'archive' => 'neutral'];
$labels = \App\Modules\Cms\PageService::STATUS_LABELS;
$fmt = static fn (?string $d): string => $d === null ? '' : (new DateTimeImmutable($d))->format('d/m/Y H:i');
$order = static fn (array $row, string $dir, string $label): string => '<form method="post" action="' . e($base . '/' . $row['id'] . '/ordre') . '" class="inline-form">'
    . '<input type="hidden" name="_csrf" value="' . e($csrfToken) . '"><input type="hidden" name="dir" value="' . $dir . '">'
    . '<button class="btn btn-ghost btn-sm" type="submit"><span>' . $label . '<span class="visually-hidden"> : ' . e($row['title']) . '</span></span></button></form>';
?>
<?= ui('page-header', ['title' => 'Pages', 'subtitle' => 'Pages du site public, rangées par rubrique. Une page n\'est visible du public qu\'une fois publiée.'],
    ui('button', ['label' => 'Nouvelle page', 'href' => $base . '/nouvelle', 'icon' => 'plus'])) ?>
<?php if ($rows === []): ?>
<?= ui('panel', ['title' => 'Contenu de départ du site'], '<p>Le site est vide. Vous pouvez créer les <strong>11 pages et les menus</strong> tirés du <strong>cahier des charges 2026–2027</strong> (accueil, La Mutuelle, adhésion, actions sociales, emploi, formation, gouvernance, partenaires, contact…). <strong>Ce cahier n\'est pas encore adopté par les instances</strong> : relisez chaque page avant de la laisser en ligne. Mot du Président, historique, mentions légales et confidentialité sont créés comme modèles « À COMPLÉTER » ; la galerie n\'est pas créée.</p>'
    . ($can('cms.pages.manage') ? '<form method="post" action="' . e($base) . '/contenu-depart"><input type="hidden" name="_csrf" value="' . e($csrfToken) . '"><input type="hidden" name="mode" value="brouillon">' . ui('button', ['label' => 'Créer en brouillon (à relire, puis publier)', 'type' => 'submit', 'variant' => 'secondary']) . '</form>' : '')
    . ($can('cms.pages.manage') && $can('cms.publish') ? '<form method="post" action="' . e($base) . '/contenu-depart"><input type="hidden" name="_csrf" value="' . e($csrfToken) . '"><input type="hidden" name="mode" value="publie">' . ui('button', ['label' => 'Créer et publier tout de suite', 'type' => 'submit']) . '</form>' : '')) ?>
<?php endif; ?>
<?php if ($rows !== [] && $can('cms.publish') && array_filter($rows, static fn (array $p): bool => in_array($p['status'], ['brouillon', 'en_relecture'], true)) !== []): ?>
<form method="post" action="<?= e($base) ?>/tout-publier"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
<?= ui('button', ['label' => 'Publier toutes les pages en brouillon', 'type' => 'submit', 'variant' => 'secondary']) ?>
<span class="field-hint">Les pages restent modifiables ensuite. Les modèles contiennent des champs « À COMPLÉTER » visibles du public tant que vous ne les avez pas remplis.</span></form>
<?php endif; ?>
<?= ui('table', [
    'caption' => 'Pages du site',
    'empty' => ['title' => 'Aucune page', 'message' => 'Créez la première page du site.'],
    'rows' => $rows,
    'columns' => [
        ['title', 'Titre', '', false, static fn (array $p): string => '<span class="page-depth page-depth-' . min(4, (int) $p['depth']) . '">'
            . ((int) $p['depth'] > 0 ? '<span class="visually-hidden">Sous-page de niveau ' . ((int) $p['depth'] + 1) . ' : </span>' : '')
            . '<a class="cell-link" href="' . e($base . '/' . $p['id']) . '">' . e($p['title']) . '</a> <span class="page-slug">/' . e($p['slug']) . '</span></span>'],
        ['status', 'État', '', false, static fn (array $p): string => ui('badge', ['kind' => $kinds[$p['status']] ?? 'neutral', 'label' => $labels[$p['status']] ?? $p['status']])
            . ($p['live'] && $p['status'] !== 'publie' ? ' ' . ui('badge', ['kind' => 'ok', 'label' => 'Version en ligne']) : '')
            . ($p['has_copy'] ? ' ' . ui('badge', ['kind' => 'warn', 'label' => 'Modifications à publier']) : ''), 'status'],
        ['author', 'Auteur'],
        ['updated_at', 'Mise à jour', '', false, static fn (array $p): string => e($fmt($p['updated_at']))],
    ],
    'row_actions' => static fn (array $p): string => $order($p, 'up', 'Monter') . $order($p, 'down', 'Descendre'),
]) ?>
<?php include __DIR__ . '/_a-fournir.php'; ?>
