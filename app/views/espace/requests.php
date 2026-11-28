<?php declare(strict_types=1); /** @var list<array> $requests @var bool $filing @var ?string $error @var string $csrfToken @var array $member */
$canWrite = ($member['access'] ?? '') === 'complet';
?>
<h1>Mes demandes d'assistance</h1>
<p>Toute aide est examinée par la Mutuelle selon ses critères et ses ressources : une demande ne donne aucun droit automatique.</p>
<?php if ($error !== null): ?><?= ui('alert', ['kind' => 'error', 'message' => $error]) ?><?php endif; ?>
<?php if ($filing && $canWrite): ?><p><?= ui('button', ['label' => 'Déposer une nouvelle demande', 'href' => '/espace/demandes/nouvelle', 'variant' => 'secondary']) ?></p><?php endif; ?>
<?php if ($requests === []): ?><p>Aucune demande enregistrée.</p><?php endif; ?>
<?php foreach ($requests as $q):
    $upload = '';
    if (isset($q['documents_requested']) && $canWrite) {
        $upload = '<form method="post" enctype="multipart/form-data" action="/espace/demandes/' . e($q['reference']) . '/pieces"><input type="hidden" name="_csrf" value="' . e($csrfToken) . '">'
            . ui('file-input', ['name' => 'piece1', 'label' => 'Pièce 1', 'accept' => '.pdf,.jpg,.jpeg,.png', 'max_mb' => 5])
            . ui('file-input', ['name' => 'piece2', 'label' => 'Pièce 2 (facultatif)', 'accept' => '.pdf,.jpg,.jpeg,.png', 'max_mb' => 5])
            . ui('file-input', ['name' => 'piece3', 'label' => 'Pièce 3 (facultatif)', 'accept' => '.pdf,.jpg,.jpeg,.png', 'max_mb' => 5])
            . ui('field', ['name' => 'sante', 'label' => 'Ces pièces contiennent-elles des informations de santé ?', 'type' => 'select', 'required' => true,
                'options' => ['' => 'Choisissez', 'non' => 'Non', 'oui' => 'Oui']])
            . ui('button', ['label' => 'Envoyer les pièces', 'type' => 'submit']) . '</form>';
    }
?>
<?= ui('panel', ['title' => $q['reference'] . ' — ' . $q['type']], '<p>Reçue le ' . e(date_fr($q['received_at'])) . ' · <strong>' . e($q['status']) . '</strong></p>'
    . (isset($q['documents_requested']) ? '<p>Pièces demandées : ' . e((string) $q['documents_requested']) . '</p>' : '')
    . (isset($q['decision']) ? '<p>Décision : ' . e($q['decision']) . '</p><p>' . e((string) $q['message']) . '</p>' : '')
    . (isset($q['amount_granted']) ? '<p>Montant accordé : ' . e(\App\Core\Money::format($q['amount_granted'])) . '</p>' : '') . $upload) ?>
<?php endforeach; ?>
