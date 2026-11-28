<?php declare(strict_types=1);
/** @var array $m @var list<array> $deps @var ?array $open @var array $fields */
$row = static fn (string $k, ?string $v): string => $v === null || $v === '' ? '' : '<dt>' . e($k) . '</dt><dd>' . e($v) . '</dd>';
$identity = $row('Nom', $m['last_name']) . $row('Prénoms', $m['first_names']) . $row('Sexe', $m['sex']) . $row('Date de naissance', $m['birth_date'] ? date_fr($m['birth_date']) : null)
    . $row('Lieu de naissance', $m['birth_place']) . $row('Nationalité', $m['nationality']);
$contact = $row('Téléphone', $m['phone']) . $row('Second téléphone', $m['phone_alt']) . $row('Adresse e-mail', $m['email']) . $row('Adresse', $m['address']);
$work = $row('Profession', $m['profession']) . $row('Spécialité', $m['specialty']) . $row('Situation professionnelle', $m['employment_status']) . $row('Employeur', $m['employer'])
    . $row('Zone', $m['zone']) . $row('Adhérent depuis', $m['joined_at'] ? date_fr($m['joined_at']) : null) . $row('Numéro', $m['member_number']);
?>
<h1>Ma fiche</h1>
<?php if ($m['photo_file_id'] !== null): ?><p><img src="/espace/photo" alt="Ma photo d'identité" width="96" height="120"></p><?php endif; ?>
<?= ui('panel', ['title' => 'Identité'], '<dl class="kv">' . $identity . '</dl>') ?>
<?= ui('panel', ['title' => 'Coordonnées'], '<dl class="kv">' . $contact . '</dl>') ?>
<?= ui('panel', ['title' => 'Situation'], '<dl class="kv">' . $work . '</dl>') ?>
<?php if ($deps !== []): ?>
<?= ui('panel', ['title' => 'Mes ayants droit'], '<ul>' . implode('', array_map(static fn (array $d): string => '<li>' . e($d['last_name'] . ' ' . $d['first_names']) . ' (' . e($d['relationship']) . ')</li>', $deps)) . '</ul>') ?>
<?php endif; ?>
<?php if ($open !== null): ?>
<?= ui('alert', ['kind' => 'info', 'message' => 'Une demande de correction est en cours d\'examen depuis le ' . date_fr($open['created_at']) . '.']) ?>
<?php elseif (($member['access'] ?? '') === 'complet'): ?>
<p><?= ui('button', ['label' => 'Demander une correction', 'href' => '/espace/fiche/correction', 'variant' => 'secondary']) ?></p>
<?php endif; ?>
<p>Pour modifier vos ayants droit, vos pièces ou votre statut, adressez-vous à la Mutuelle.</p>
