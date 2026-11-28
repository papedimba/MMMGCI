<?php declare(strict_types=1);
/** @var array $m @var array $situation @var ?array $last @var list<array> $requests @var int $unread */
?>
<h1>Bonjour <?= e($m['first_names']) ?></h1>
<p>Membre n° <strong><?= e($m['member_number']) ?></strong> · statut : <?= e($m['status_label']) ?></p>
<?php if ($unread > 0): ?><?= ui('alert', ['kind' => 'info', 'message' => $unread . ' nouveau' . ($unread > 1 ? 'x' : '') . ' message' . ($unread > 1 ? 's' : '') . ' : ouvrez la rubrique Messages.']) ?><?php endif; ?>
<?= ui('panel', ['title' => 'Mes cotisations'], '<p>' . ($situation['unpaid_calls'] === 0 ? 'Aucun appel échu impayé.'
    : e((string) $situation['unpaid_calls']) . ' appel' . ($situation['unpaid_calls'] > 1 ? 's' : '') . ' échu' . ($situation['unpaid_calls'] > 1 ? 's' : '') . ' impayé' . ($situation['unpaid_calls'] > 1 ? 's' : '') . ', reste dû : ' . e(\App\Core\Money::format($situation['amount_due'])) . '.')
    . (isset($situation['up_to_date']) ? ' ' . ($situation['up_to_date'] ? 'Vous êtes à jour.' : 'Vous n\'êtes pas à jour.') : '') . '</p>'
    . ($last !== null ? '<p>Dernier paiement enregistré : ' . e(date_fr($last['paid_at'])) . '.</p>' : '')) ?>
<?= ui('panel', ['title' => 'Mes demandes d\'assistance'], $requests === [] ? '<p>Aucune demande en cours.</p>'
    : '<ul>' . implode('', array_map(static fn (array $q): string => '<li><strong>' . e($q['reference']) . '</strong> : ' . e($q['status']) . '</li>', $requests)) . '</ul>') ?>
