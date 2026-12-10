<?php declare(strict_types=1);
/** @var array $c @var array $m @var array $labels @var ?string $error */
$rows = '';
$changed = false;
foreach ($c['fields'] as $k => $f) {
    $now = $m[$k] === null ? '' : (string) $m[$k];
    $stale = $now !== ($f['avant'] === null ? '' : (string) $f['avant']);
    $changed = $changed || $stale;
    $rows .= '<tr><th scope="row">' . e($labels[$k] ?? $k) . '</th><td>' . e($now) . ($stale ? ' <em>(a changé depuis la demande)</em>' : '') . '</td><td>' . e((string) ($f['apres'] ?? '')) . '</td></tr>';
}
?>
<?= ui('page-header', ['title' => 'Demande de correction', 'subtitle' => $m['last_name'] . ' ' . $m['first_names'] . ' — ' . $m['member_number']]) ?>
<?php if ($error !== null): ?><?= ui('alert', ['kind' => 'error', 'message' => $error]) ?><?php endif; ?>
<?php if ($changed): ?><?= ui('alert', ['kind' => 'warn', 'message' => 'La fiche a changé depuis cette demande : vérifiez avant d\'accepter.']) ?><?php endif; ?>
<table class="table"><caption>Valeurs de la fiche et valeurs demandées</caption><thead><tr><th scope="col">Champ</th><th scope="col">Fiche aujourd'hui</th><th scope="col">Valeur demandée</th></tr></thead><tbody><?= $rows ?></tbody></table>
<?php if ($c['status'] === 'soumise'): ?>
<form method="post" action="/admin/espace/corrections/<?= e((string) $c['id']) ?>/accepter">
<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
<?= ui('button', ['label' => 'Accepter la correction', 'type' => 'submit']) ?>
</form>
<form method="post" action="/admin/espace/corrections/<?= e((string) $c['id']) ?>/refuser">
<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
<?= ui('field', ['name' => 'message', 'label' => 'Motif du refus (montré à l\'adhérent)', 'type' => 'textarea', 'required' => true, 'hint' => '500 caractères au plus. Aucune donnée de santé.', 'attrs' => ['maxlength' => 500]]) ?>
<?= ui('button', ['label' => 'Refuser la demande', 'type' => 'submit', 'variant' => 'secondary']) ?>
</form>
<?php else: ?><p>Demande déjà traitée.</p><?php endif; ?>
