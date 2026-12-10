<?php declare(strict_types=1); /** @var list<array> $types @var list<array> $deps @var array $values @var ?string $error @var string $csrfToken */
$typeOptions = ['' => 'Choisissez un type'];
foreach ($types as $t) { $typeOptions[(string) $t['id']] = $t['name']; }
$depOptions = ['' => 'Moi-même'];
foreach ($deps as $d) { $depOptions[(string) $d['id']] = $d['last_name'] . ' ' . $d['first_names'] . ' (' . $d['relationship'] . ')'; }
?>
<h1>Nouvelle demande d'assistance</h1>
<p>La Mutuelle examine chaque demande selon ses critères et ses ressources : elle ne donne aucun droit automatique à une aide. N'écrivez pas ici d'informations de santé détaillées : elles pourront être demandées ensuite.</p>
<?php if ($error !== null): ?><?= ui('alert', ['kind' => 'error', 'message' => $error]) ?><?php endif; ?>
<form method="post" action="/espace/demandes/nouvelle">
<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
<?= ui('field', ['name' => 'type_id', 'label' => 'Type de demande', 'type' => 'select', 'required' => true, 'options' => $typeOptions, 'value' => (string) ($values['type_id'] ?? '')]) ?>
<?php if (count($depOptions) > 1): ?><?= ui('field', ['name' => 'beneficiary_id', 'label' => 'Pour qui ?', 'type' => 'select', 'options' => $depOptions, 'value' => (string) ($values['beneficiary_id'] ?? '')]) ?><?php endif; ?>
<?= ui('field', ['name' => 'description', 'label' => 'Décrivez votre demande', 'type' => 'textarea', 'required' => true, 'hint' => '5 000 caractères au plus.', 'value' => (string) ($values['description'] ?? ''), 'attrs' => ['maxlength' => 5000]]) ?>
<?= ui('button', ['label' => 'Envoyer la demande', 'type' => 'submit']) ?>
</form>
