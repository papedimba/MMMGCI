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
// Carrousel d'images (modifiable dans l'administration : Site web › Carrousel d'accueil). L'image à la une de la page, si elle existe, passe en premier ;
// sans diapositive publiée, le livret maritime reste affiché seul. Sans JavaScript : bande défilante au doigt ; avec : boutons, points et pause.
$slides ??= [];
if ($slides === [] && $hero === null) {
    $slides = [['title' => 'Illustration : le livret maritime', 'body' => null, 'link' => null, 'fit' => 'contain',
        'img' => ['url' => '/assets/img/art/livret.svg', 'alt' => "Illustration d'un livret maritime ouvert, tamponné d'une ancre", 'width' => null, 'height' => null, 'variants' => []]]];
}
$total = count($slides) + ($hero !== null ? 1 : 0);
$n = 0;
?>
<div class="home-carousel" role="region" aria-roledescription="carrousel" aria-label="Images de la Mutuelle" data-carousel>
<ul class="hc-track">
<?php if ($hero !== null): ?>
<li class="hc-slide" role="group" aria-roledescription="diapositive" aria-label="<?= e((string) ++$n . ' sur ' . $total) ?>">
<figure class="hc-fig hc-cover"><?= responsive_img($hero, '(min-width: 60em) 40vw, 100vw', true) ?></figure>
</li>
<?php endif; ?>
<?php foreach ($slides as $sl): ?>
<li class="hc-slide" role="group" aria-roledescription="diapositive" aria-label="<?= e((string) ++$n . ' sur ' . $total) ?>">
<figure class="hc-fig hc-<?= e($sl['fit']) ?>"><?= responsive_img($sl['img'], '(min-width: 60em) 40vw, 100vw', $n === 1) ?>
<figcaption><?php if ($sl['link'] !== null): ?><a href="<?= e($sl['link']) ?>"><?= e($sl['title']) ?></a><?php else: ?><?= e($sl['title']) ?><?php endif; ?><?php if ($sl['body'] !== null): ?><span class="hc-text"><?= e($sl['body']) ?></span><?php endif; ?></figcaption></figure>
</li>
<?php endforeach; ?>
</ul>
<div class="hc-controls" hidden>
<button type="button" class="hc-btn hc-prev" data-hc-prev aria-label="Image précédente"><?= ui_icon('chevron-right') ?></button>
<button type="button" class="hc-btn hc-play" data-hc-play aria-label="Mettre en pause le défilement automatique"><span>Pause</span></button>
<button type="button" class="hc-btn hc-next" data-hc-next aria-label="Image suivante"><?= ui_icon('chevron-right') ?></button>
<span class="hc-dots" data-hc-dots></span>
</div>
<?php if ($total > 1): ?><script src="<?= e(asset_url('/assets/js/carousel.js')) ?>" defer></script>
<?php endif; ?>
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
