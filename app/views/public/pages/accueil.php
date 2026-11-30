<?php declare(strict_types=1);
/**
 * Accueil (gabarit « accueil », servi à /) : le héro est la carte imprimée du livret (bande de cordage, titre et extrait de la page,
 * actions), à côté de l'image à la une ou, à défaut, d'un dessin du métier présenté comme illustration. Puis les blocs de la page.
 * @var array<string,mixed> $page @var string $body @var array{url:string,alt:?string,width:?int,height:?int}|null $hero
 * @var ?string $adhesion formulaire d'adhésion (ouvert) ou page d'information « adhesion » @var bool $adhesionOpen @var bool $aides un bloc « domaines » existe (ancre #aides)
 */
$motto = 'Un nouveau jour se lève'; // devise du gabarit (pied de page), reprise sur la carte sauf si elle est déjà le titre
$title = plain($page['title']);
$excerpt = plain($page['excerpt'] ?? '');
$hero ??= null;
?>
<?php
// Accès rapides : seulement vers les pages réellement en ligne (présentes dans le menu principal) ; textes de navigation tirés des rubriques du cahier des charges.
$items = [];
foreach (($site['header'] ?? []) as $it) {
    $items[plain($it['href'] ?? '')] = $it;
    foreach (($it['children'] ?? []) as $c) {
        $items[plain($c['href'] ?? '')] = $c;
    }
}
$quick = [];
foreach ([['/adhesion', 'user-plus', 'Adhésion', 'Conditions, pièces du dossier et carte de membre.'],
    ['/actions-sociales', 'heart', 'Actions sociales', 'Domaines d’intervention, sous réserve des ressources et après examen du dossier.'],
    ['/emploi', 'handshake', 'Emploi', 'Mise en relation avec les armements et diffusion d’opportunités.'],
    ['/formation', 'anchor', 'Formation', 'Information et orientation vers les formations professionnelles.']] as [$href, $icon, $label, $text]) {
    if (isset($items[$href])) {
        $quick[] = [$href, $icon, $label, $text];
    }
}
?>
<article class="pub-home">
<section class="home-hero" aria-labelledby="titre-accueil">
<div class="home-copy">
<p class="home-eyebrow">Mutuelle des Marins Marchands et Gens de Mer de Côte d'Ivoire</p>
<h1 id="titre-accueil"><span><?= e($title) ?></span></h1>
<?php if ($excerpt !== ''): ?><p class="home-lead"><?= e($excerpt) ?></p>
<?php endif; ?>
<?php if (!empty($adhesion) || !empty($aides)): ?>
<p class="home-actions">
<?php if (!empty($adhesion)): ?><a class="btn btn-primary" href="<?= e($adhesion) ?>"><span><?= e(empty($adhesionOpen) ? 'Comment adhérer' : 'Demander mon adhésion') ?></span></a>
<?php endif; ?>
<?php if (!empty($aides)): ?><a class="home-link" href="#aides">Voir les aides</a>
<?php endif; ?>
</p>
<?php endif; ?>
<?php if (mb_strtolower($title) !== mb_strtolower($motto)): ?><p class="home-motto"><?= e($motto) ?></p>
<?php endif; ?>
</div>
<?php
// Carrousel d'images au même niveau que le livret maritime : l'image à la une de la page (si elle existe) ou le livret en premier, puis les images de la Mutuelle
// (affiches et photos fournies par elle). Sans JavaScript : bande défilante par balayage ; avec : boutons, points et défilement automatique pausable.
$extra = require __DIR__ . '/_home_slides.php';
$total = 1 + ($hero !== null ? 1 : 0) + count($extra);
$n = 0;
?>
<div class="home-carousel" role="region" aria-roledescription="carrousel" aria-label="Images de la Mutuelle" data-carousel>
<ul class="hc-track">
<li class="hc-slide" role="group" aria-roledescription="diapositive" aria-label="<?= e((string) ++$n . ' sur ' . $total) ?>">
<figure class="home-figure">
<?php if ($hero !== null): ?>
<?= responsive_img($hero, '(min-width: 60em) 40vw, 100vw', true) ?>
<?php else: ?>
<img class="home-art" src="/assets/img/art/livret.svg" alt="Illustration d'un livret maritime ouvert, tamponné d'une ancre" width="480" height="360">
<figcaption>Illustration : le livret maritime</figcaption>
<?php endif; ?>
</figure>
</li>
<?php if ($hero !== null): ?>
<li class="hc-slide" role="group" aria-roledescription="diapositive" aria-label="<?= e((string) ++$n . ' sur ' . $total) ?>">
<figure class="hc-fig hc-contain"><img src="/assets/img/art/livret.svg" alt="Illustration d'un livret maritime ouvert, tamponné d'une ancre" width="480" height="360" loading="lazy"><figcaption>Illustration : le livret maritime</figcaption></figure>
</li>
<?php endif; ?>
<?php foreach ($extra as $sl): ?>
<li class="hc-slide" role="group" aria-roledescription="diapositive" aria-label="<?= e((string) ++$n . ' sur ' . $total) ?>">
<figure class="hc-fig hc-<?= e($sl['fit']) ?>"><img src="<?= e(asset_url('/assets/img/home/' . $sl['file'] . '-1100.jpg')) ?>" srcset="<?= e(asset_url('/assets/img/home/' . $sl['file'] . '-640.jpg')) ?> 640w, <?= e(asset_url('/assets/img/home/' . $sl['file'] . '-1100.jpg')) ?> 1100w" sizes="(min-width: 60em) 40vw, 100vw" alt="<?= e($sl['alt']) ?>" width="<?= e((string) $sl['w']) ?>" height="<?= e((string) $sl['h']) ?>" loading="lazy" decoding="async"><figcaption><?= e($sl['caption']) ?></figcaption></figure>
</li>
<?php endforeach; ?>
</ul>
<div class="hc-controls" hidden>
<button type="button" class="hc-btn hc-prev" data-hc-prev aria-label="Image précédente"><?= ui_icon('chevron-right') ?></button>
<button type="button" class="hc-btn hc-play" data-hc-play aria-label="Mettre en pause le défilement automatique"><span>Pause</span></button>
<button type="button" class="hc-btn hc-next" data-hc-next aria-label="Image suivante"><?= ui_icon('chevron-right') ?></button>
<span class="hc-dots" data-hc-dots></span>
</div>
<script src="<?= e(asset_url('/assets/js/carousel.js')) ?>" defer></script>
</div>
</section>
<?php if ($quick !== []): ?>
<nav class="home-quick" aria-label="Accès rapide">
<?php foreach ($quick as [$href, $icon, $label, $text]): ?>
<a class="home-quick-card" href="<?= e($href) ?>"><?= ui_icon($icon) ?><h2><?= e($label) ?></h2><p><?= e($text) ?></p><span class="more">Découvrir</span></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<div class="home-band<?= e($quick !== [] ? ' has-quick' : '') ?>">
<div class="home-body">
<?= $body ?>
</div>
</div>
</article>
