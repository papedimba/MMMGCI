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
// Maquette du commanditaire (10/12/2026) : bandeau marine avec le carrousel, bande de valeurs, prestations, actualités, Espace Membre, puis les blocs de la page.
// Contenu réel seulement : aucun chiffre, coordonnée ni actualité inventés ; les cartes ne pointent que vers des pages en ligne.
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
$news ??= [];
?>
<article class="pub-home">
<section class="home-hero" aria-labelledby="titre-accueil">
<div class="home-copy">
<h1 id="titre-accueil"><span class="hw-1">Bienvenue à la</span> <span class="hw-2">Mutuelle des Marins Marchands</span> <span class="hw-3">et Gens de Mer de Côte d'Ivoire</span></h1>
<p class="home-lead">Une mutuelle au service des marins, des gens de mer et de leurs familles, pour une meilleure protection sociale et un accompagnement durable.</p>
<?php if (!empty($adhesion) || !empty($aides)): ?>
<p class="home-actions">
<?php if (!empty($adhesion)): ?><a class="btn btn-gold" href="<?= e($adhesion) ?>"><span><?= e(empty($adhesionOpen) ? 'Comment adhérer' : 'Devenir adhérent') ?></span><?= ui_icon('chevron-right') ?></a>
<?php endif; ?>
<?php if (!empty($aides)): ?><a class="btn btn-outline-light" href="#aides"><span>Découvrir nos prestations</span></a>
<?php endif; ?>
</p>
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
<ul class="home-values" aria-label="Nos valeurs">
<li><?= ui_icon('shield') ?><span>Protection<br>sociale</span></li>
<li><?= ui_icon('users') ?><span>Solidarité<br>et entraide</span></li>
<li><?= ui_icon('heart') ?><span>Accompagnement<br>des familles</span></li>
<li><?= ui_icon('anchor') ?><span>Emploi<br>et formation</span></li>
</ul>
<?php $more = null; foreach (($site['header'] ?? []) as $it) { if (\App\Modules\Cms\Blocks::isSafeUrl(plain($it['href'] ?? '')) && plain($it['href'] ?? '') !== '' && !in_array(plain($it['href']), ['/adhesion', '/emploi', '/formation', '/actions-sociales'], true)) { $more = plain($it['href']); break; } } ?>
<section class="home-about" aria-labelledby="titre-propos">
<img src="/assets/img/home/navire-640.jpg" srcset="/assets/img/home/navire-640.jpg 640w, /assets/img/home/navire-1100.jpg 1100w" sizes="(min-width: 60em) 30vw, 100vw" alt="Un porte-conteneurs bleu et rouge en mer, à l'approche d'un port" width="640" height="453" loading="lazy">
<div>
<h2 id="titre-propos">À propos de la Mutuelle</h2>
<?php if ($excerpt !== ''): ?><p><?= e($excerpt) ?></p>
<?php endif; ?>
<?php if ($more !== null): ?><p><a class="btn btn-secondary" href="<?= e($more) ?>"><span>En savoir plus</span><?= ui_icon('chevron-right') ?></a></p>
<?php endif; ?>
</div>
<?php $vit = $site['vitrine'] ?? []; $stats = [['users', 'stat_adherents', 'Adhérents'], ['users', 'stat_beneficiaires', 'Bénéficiaires'], ['anchor', 'stat_partenaires', 'Entreprises partenaires'], ['calendar', 'stat_anciennete', "d'existence"]]; ?>
<?php if ($vit !== []): ?>
<dl class="home-stats">
<?php foreach ($stats as [$ic, $k, $lab]): ?><div><?= ui_icon($ic) ?><dt><?= e($vit[$k] ?? '') ?></dt><dd><?= e($lab) ?></dd></div>
<?php endforeach; ?>
</dl>
<?php endif; ?>
</section>
<?php if ($quick !== []): ?>
<section class="home-prestations" aria-labelledby="titre-prestations">
<h2 id="titre-prestations"><span>Nos principales prestations</span></h2>
<nav class="home-quick" aria-label="Accès rapide">
<?php foreach ($quick as [$href, $icon, $label, $text]): ?>
<a class="home-quick-card" href="<?= e($href) ?>"><?= ui_icon($icon) ?><h3><?= e($label) ?></h3><p><?= e($text) ?></p><span class="more">Découvrir</span></a>
<?php endforeach; ?>
</nav>
</section>
<?php endif; ?>
<div class="home-split">
<?php
// Maquette : sans actualité publiée, deux exemples provisoires (à remplacer en publiant de vraies actualités).
$sample = $news === [] ? [['Assemblée générale ordinaire 2026', "La MMMGCI informe ses membres que l'Assemblée générale se tiendra le 25 janvier 2027 à Abidjan.", '05 déc. 2026', 'Communiqué', '/assets/img/home/reunion-salle-640.jpg'],
    ['Nouveau partenariat santé', "Un accord de partenariat a été signé avec le CHU de Treichville pour une meilleure prise en charge de nos adhérents.", '28 nov. 2026', 'Partenariat', '/assets/img/home/navire-640.jpg']] : [];
?>
<?php if ($news !== [] || $sample !== []): ?>
<section class="home-news" aria-labelledby="titre-actus">
<h2 id="titre-actus">Actualités &amp; communiqués <a href="/actualites">Voir tout</a></h2>
<ul>
<?php foreach ($news as $a): ?>
<li><h3><a href="<?= e(sprintf(\App\Modules\Cms\PublishedContent::ARTICLE_PATH, plain($a['slug']))) ?>"><?= e(plain($a['title'])) ?></a></h3>
<?php if (plain($a['published_at'] ?? '') !== ''): ?><p class="pub-meta"><?= e(date_long_fr(plain($a['published_at']))) ?></p>
<?php endif; ?>
<?php if (plain($a['excerpt'] ?? '') !== ''): ?><p><?= e(plain($a['excerpt'])) ?></p>
<?php endif; ?>
</li>
<?php endforeach; ?>
<?php foreach ($sample as [$st, $sx, $sd, $sc, $si]): ?>
<li class="home-sample"><img src="<?= e($si) ?>" alt="" width="640" height="426" loading="lazy"><div><h3><?= e($st) ?></h3><p><?= e($sx) ?></p><p class="pub-meta"><?= e($sd) ?> · <span class="home-tag"><?= e($sc) ?></span></p></div></li>
<?php endforeach; ?>
</ul>
</section>
<?php endif; ?>
<section class="home-member" aria-labelledby="titre-membre">
<h2 id="titre-membre">Espace Membre</h2>
<p>Votre espace personnel, depuis un téléphone ou un ordinateur :</p>
<ul>
<li><?= ui_icon('check') ?><span>Suivre vos cotisations et vos reçus</span></li>
<li><?= ui_icon('check') ?><span>Suivre vos demandes d’assistance</span></li>
<li><?= ui_icon('check') ?><span>Consulter votre fiche et demander une correction</span></li>
<li><?= ui_icon('check') ?><span>Retrouver votre carte de membre</span></li>
</ul>
<p><a class="btn btn-gold" href="/espace/connexion"><span>Se connecter</span></a></p>
</section>
</div>
<div class="home-band">
<div class="home-body">
<?= $body ?>
</div>
</div>
</article>
