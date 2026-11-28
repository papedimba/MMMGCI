<?php declare(strict_types=1); /** @var list<array> $requests */ ?>
<h1>Mes demandes d'assistance</h1>
<p>Toute aide est examinée par la Mutuelle selon ses critères et ses ressources : une demande ne donne aucun droit automatique.</p>
<?php if ($requests === []): ?><p>Aucune demande enregistrée.</p><?php endif; ?>
<?php foreach ($requests as $q): ?>
<?= ui('panel', ['title' => $q['reference'] . ' — ' . $q['type']], '<p>Reçue le ' . e(date_fr($q['received_at'])) . ' · <strong>' . e($q['status']) . '</strong></p>'
    . (isset($q['documents_requested']) ? '<p>Pièces demandées : ' . e((string) $q['documents_requested']) . '</p>' : '')
    . (isset($q['decision']) ? '<p>Décision : ' . e($q['decision']) . '</p><p>' . e((string) $q['message']) . '</p>' : '')
    . (isset($q['amount_granted']) ? '<p>Montant accordé : ' . e(\App\Core\Money::format($q['amount_granted'])) . '</p>' : '')) ?>
<?php endforeach; ?>
