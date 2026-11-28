<?php declare(strict_types=1);
/** @var array $fields @var array $current @var array $values @var ?string $error @var ?array $open */
?>
<h1>Demander une correction</h1>
<p>Indiquez uniquement ce qui doit changer : la Mutuelle vérifie puis met votre fiche à jour. Votre fiche n'est pas modifiée avant cette vérification.</p>
<?php if ($error !== null): ?><?= ui('alert', ['kind' => 'error', 'message' => $error]) ?><?php endif; ?>
<form method="post" action="/espace/fiche/correction">
<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
<?php foreach ($fields as $k => $label): ?>
<?= ui('field', ['name' => $k, 'label' => $label, 'value' => (string) ($values[$k] ?? $current[$k] ?? ''), 'attrs' => ['maxlength' => 255]]) ?>
<?php endforeach; ?>
<?= ui('button', ['label' => 'Envoyer la demande', 'type' => 'submit']) ?>
</form>
