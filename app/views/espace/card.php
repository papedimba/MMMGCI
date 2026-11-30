<?php declare(strict_types=1); /** @var ?array $card */ ?>
<h1>Ma carte</h1>
<?php if ($card === null): ?>
<p>Aucune carte ne vous a été délivrée pour le moment. Adressez-vous à la Mutuelle.</p>
<?php else: ?>
<?= ui('panel', ['title' => 'Carte de membre'], '<dl class="kv"><dt>Titulaire</dt><dd>' . e($card['last_name'] . ' ' . $card['first_names']) . '</dd><dt>Numéro de membre</dt><dd>' . e($card['member_number'])
    . '</dd><dt>Numéro de carte</dt><dd>' . e($card['card_number']) . '</dd><dt>Délivrée le</dt><dd>' . e(date_fr($card['issued_at'])) . '</dd>'
    . ($card['expires_at'] !== null ? '<dt>Valable jusqu\'au</dt><dd>' . e(date_fr($card['expires_at'])) . '</dd>' : '') . '</dl>') ?>
<?php endif; ?>
