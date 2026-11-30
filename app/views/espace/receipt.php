<?php declare(strict_types=1); /** @var array $rec */ ?>
<h1>Reçu <?= e($rec['receipt_number']) ?></h1>
<?= ui('panel', ['title' => 'Paiement de cotisation'], '<dl class="kv"><dt>Adhérent</dt><dd>' . e($rec['last_name'] . ' ' . $rec['first_names']) . ' (' . e($rec['member_number']) . ')</dd>'
    . '<dt>Montant</dt><dd>' . e(\App\Core\Money::format(\App\Core\Money::fromDecimal((string) $rec['amount']))) . '</dd><dt>Date</dt><dd>' . e(date_fr($rec['paid_at'])) . '</dd>'
    . ($rec['type'] !== null ? '<dt>Objet</dt><dd>' . e($rec['type'] . ' — ' . $rec['period_label']) . '</dd>' : '') . '</dl>') ?>
<p>Pour imprimer ce reçu, utilisez la fonction d'impression de votre navigateur.</p>
