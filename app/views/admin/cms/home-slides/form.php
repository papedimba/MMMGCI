<?php declare(strict_types=1);
/** @var string $base @var ?array<string,mixed> $row @var array<string,string> $values @var array<string,string> $errors @var string $errorSummary @var bool $locked @var string $publication @var string $csrfToken
 * @var array<int|string,string> $images @var array<string,string> $fits @var ?string $asset */
$edit = $row !== null;
$err = static fn (string $k): string => $errors[$k] ?? '';
$lock = $locked ? ['attrs' => ['disabled' => true]] : [];
$fields = ['title', 'body', 'alt', 'link_url', 'media_id', 'fit', 'sort_order'];
?>
<?= ui('page-header', ['title' => $edit ? 'Modifier la diapositive' : 'Nouvelle diapositive', 'subtitle' => $edit ? (string) $row['title'] : '', 'breadcrumbs' => [['Carrousel d\'accueil', $base], [$edit ? 'Modifier' : 'Nouvelle']]]) ?>
<?= $errorSummary ?>
<?php if ($locked): ?><?= ui('alert', ['kind' => 'info', 'message' => 'Cette diapositive est publiée : seul un publicateur peut la modifier.']) ?><?php endif; ?>
<form method="post" action="<?= e($edit ? $base . '/' . $row['id'] : $base . '/nouveau') ?>" class="page-form">
<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
<?= ui('panel', ['title' => 'Image'], '<div class="form-grid">'
    . ($edit && $asset !== null ? '<p class="field-hint">Image actuelle : <strong>' . e(basename((string) $asset)) . '</strong> (livrée avec le site). Choisissez une image de la médiathèque pour la remplacer.</p>' : '')
    . ui('field', array_replace_recursive(['name' => 'media_id', 'label' => 'Image de la médiathèque', 'type' => 'select', 'value' => $values['media_id'] ?? '', 'options' => $images, 'required' => !$edit, 'error' => $err('media_id'),
        'hint' => 'Envoyez d\'abord la photo dans Site web › Médias (JPG, PNG ou WebP, 5 Mo au plus), avec son texte alternatif.'], $lock))
    . ui('field', array_replace_recursive(['name' => 'fit', 'label' => 'Cadrage', 'type' => 'select', 'value' => $values['fit'] ?? 'cover', 'options' => $fits, 'required' => true, 'error' => $err('fit')], $lock))
    . ui('field', array_replace_recursive(['name' => 'alt', 'label' => 'Description de l\'image (texte alternatif)', 'type' => 'textarea', 'value' => $values['alt'] ?? '', 'error' => $err('alt'),
        'hint' => 'Décrit l\'image aux personnes qui ne la voient pas (255 caractères). Vide : celle de la médiathèque est reprise.', 'attrs' => ['maxlength' => 255]], $lock))
    . '</div>') ?>
<?= ui('panel', ['title' => 'Texte affiché sous l\'image'], '<div class="form-grid">'
    . ui('field', array_replace_recursive(['name' => 'title', 'label' => 'Légende', 'value' => $values['title'] ?? '', 'required' => true, 'error' => $err('title'), 'hint' => '120 caractères au plus.', 'attrs' => ['maxlength' => 120]], $lock))
    . ui('field', array_replace_recursive(['name' => 'body', 'label' => 'Texte (facultatif)', 'type' => 'textarea', 'value' => $values['body'] ?? '', 'error' => $err('body'), 'hint' => '300 caractères au plus.', 'attrs' => ['maxlength' => 300]], $lock))
    . ui('field', array_replace_recursive(['name' => 'link_url', 'label' => 'Lien (facultatif)', 'value' => $values['link_url'] ?? '', 'error' => $err('link_url'), 'hint' => 'https://…, /page-du-site, mailto: ou tel:.'], $lock))
    . ui('field', array_replace_recursive(['name' => 'sort_order', 'label' => 'Ordre d\'affichage', 'value' => $values['sort_order'] ?? '0', 'error' => $err('sort_order'), 'hint' => 'Nombre entier : les plus petits s\'affichent d\'abord (10, 20, 30…).'], $lock))
    . '</div>') ?>
<?php if ($locked): foreach ($fields as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= e($values[$k] ?? '') ?>">
<?php endforeach; endif; ?>
<div class="form-actions form-actions-sticky">
<?php if (!$locked): ?><button class="btn btn-primary" type="submit"><span>Enregistrer</span></button><?php endif; ?>
<?= ui('button', ['label' => 'Annuler', 'variant' => 'ghost', 'href' => $base]) ?>
</div>
<input type="hidden" name="_form_complete" value="1"><?php /* DOIT rester le dernier champ : son absence révèle un envoi tronqué */ ?>
</form>
<?= $publication ?>
