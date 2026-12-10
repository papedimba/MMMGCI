<?php declare(strict_types=1); /** @var list<array> $list */ ?>
<h1>Messages</h1>
<?php if ($list === []): ?><p>Aucun message.</p><?php else: ?>
<ul class="esp-messages">
<?php foreach ($list as $m): ?>
<li><?= $m['unread'] ? '<strong>' : '' ?><a href="<?= e($m['link']) ?>"><?= e($m['text']) ?></a><?= $m['unread'] ? '</strong>' : '' ?> <small><?= e(date_fr($m['at'])) ?></small></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
