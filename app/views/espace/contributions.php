<?php declare(strict_types=1); /** @var list<array> $calls @var list<array> $pays @var array $situation */
use App\Core\Money;
$statuses = ['appelee' => 'À payer', 'partielle' => 'Payée en partie', 'payee' => 'Payée'];
?>
<h1>Mes cotisations</h1>
<p><?= $situation['unpaid_calls'] === 0 ? 'Aucun appel échu impayé.' : e((string) $situation['unpaid_calls']) . ' appel(s) échu(s) impayé(s), reste dû : ' . e(Money::format($situation['amount_due'])) . '.' ?>
<?= isset($situation['up_to_date']) ? ($situation['up_to_date'] ? ' Vous êtes à jour.' : ' Vous n\'êtes pas à jour.') : '' ?></p>
<?= ui('table', ['caption' => 'Appels de cotisation', 'rows' => $calls, 'columns' => [
    ['period_label', 'Période', 'left', false, static fn (array $c): string => e($c['type'] . ' — ' . $c['period_label'])],
    ['amount_due', 'Montant', 'right', false, static fn (array $c): string => e(Money::format(Money::fromDecimal((string) $c['amount_due'])))],
    ['due_date', 'Échéance', 'left', false, static fn (array $c): string => e(date_fr($c['due_date']))],
    ['status', 'État', 'left', false, static fn (array $c): string => e($statuses[$c['status']] ?? $c['status'])],
], 'empty' => ['title' => 'Aucun appel de cotisation.', 'message' => 'Vos appels apparaîtront ici.']]) ?>
<?= ui('table', ['caption' => 'Paiements enregistrés', 'rows' => $pays, 'columns' => [
    ['paid_at', 'Date', 'left', false, static fn (array $p): string => e(date_fr($p['paid_at']))],
    ['amount', 'Montant', 'right', false, static fn (array $p): string => e(Money::format(Money::fromDecimal((string) $p['amount'])))],
    ['receipt_number', 'Reçu', 'left', false, static fn (array $p): string => $p['receipt_number'] === null ? '—' : '<a href="/espace/recus/' . e($p['receipt_number']) . '">' . e($p['receipt_number']) . '</a>'],
], 'empty' => ['title' => 'Aucun paiement enregistré.', 'message' => 'Vos paiements apparaîtront ici.']]) ?>
