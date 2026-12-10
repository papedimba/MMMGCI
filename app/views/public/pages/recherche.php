<?php declare(strict_types=1);
/** Recherche sur le site : titres et résumés des pages et actualités en ligne. @var string $q @var list<array{title:string,url:string,excerpt:string}> $results */
?>
<article class="pub-page">
<header class="pub-head">
<h1>Recherche</h1>
</header>
<div class="pub-body">
<form class="pub-search" method="get" action="/recherche" role="search">
<label for="q">Rechercher sur le site</label>
<input id="q" name="q" type="search" value="<?= e($q) ?>" maxlength="80" autocomplete="off">
<button class="btn btn-primary" type="submit"><span>Rechercher</span></button>
</form>
<?php if ($q !== '' && $results === []): ?>
<p class="pub-empty">Aucun résultat pour cette recherche.</p>
<?php elseif ($results !== []): ?>
<ul class="pub-results">
<?php foreach ($results as $r): ?>
<li><h2><a href="<?= e($r['url']) ?>"><?= e($r['title']) ?></a></h2>
<?php if ($r['excerpt'] !== ''): ?><p><?= e($r['excerpt']) ?></p>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</div>
</article>
