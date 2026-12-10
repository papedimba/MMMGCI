<?php declare(strict_types=1);
/**
 * Gabarit du site public. $site (SiteController) : menus publiés 'header'/'footer', 'contacts' validés seulement, 'adhesion' (chemin ou null).
 * Sans $site (aperçu, vérification de carte, base injoignable) : logo seul.
 */
$site = isset($site) && is_array($site) ? $site : [];
$header = $site['header'] ?? [];
$footer = $site['footer'] ?? [];
$contacts = $site['vitrine'] ?? ($site['contacts'] ?? []); // maquette : valeurs provisoires tant que les réglages ne sont pas validés (Site\Vitrine)
// Adresses déjà validées par MenuService ; revérifiées ici (défense en profondeur) : une adresse douteuse n'est pas affichée.
$link = static function (array $item, string $class = ''): string {
    if (!\App\Modules\Cms\Blocks::isSafeUrl(plain($item['href'] ?? ''))) {
        return '';
    }
    return '<a' . ($class !== '' ? ' class="' . $class . '"' : '') . ' href="' . e(plain($item['href'] ?? '')) . '"'
        . (plain($item['target'] ?? '') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . e(plain($item['label'] ?? '')) . '</a>';
};
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'MMMGCI') ?></title>
<?php if (!empty($description) && is_string($description)): ?><meta name="description" content="<?= e($description) ?>">
<?php endif; ?>
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex">
<?php elseif (!empty($canonical) && is_string($canonical)): ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="<?= e(($ogType ?? '') === 'article' ? 'article' : 'website') ?>">
<meta property="og:site_name" content="Mutuelle des Marins Marchands et Gens de Mer de Côte d'Ivoire">
<meta property="og:locale" content="fr_FR">
<meta property="og:title" content="<?= e($title ?? 'MMMGCI') ?>">
<?php if (!empty($description) && is_string($description)): ?><meta property="og:description" content="<?= e($description) ?>">
<?php endif; ?>
<?php if (preg_match('~^https?://~i', $canonical) === 1): ?><meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<?php $ogAbs = isset($ogImage['url'], $appUrl) && is_string($appUrl) && $appUrl !== '' ? rtrim($appUrl, '/') . $ogImage['url'] : null; ?>
<?php if ($ogAbs !== null): ?><meta property="og:image" content="<?= e($ogAbs) ?>">
<?php if (plain($ogImage['alt'] ?? '') !== ''): ?><meta property="og:image:alt" content="<?= e(plain($ogImage['alt'])) ?>">
<?php endif; ?>
<?php endif; ?>
<meta name="twitter:card" content="<?= e($ogAbs !== null ? 'summary_large_image' : 'summary') ?>">
<?php endif; ?>
<?php if (isset($csrfToken)): ?><meta name="csrf-token" content="<?= e($csrfToken) ?>">
<?php endif; ?>
<link rel="icon" type="image/png" href="/assets/img/emblem-40.png">
<link rel="stylesheet" href="<?= e(asset_url('/assets/css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('/assets/css/base.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('/assets/css/components.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('/assets/css/public.css')) ?>">
<script src="<?= e(asset_url('/assets/js/js-flag.js')) ?>"></script>
<script src="<?= e(asset_url('/assets/js/app.js')) ?>" defer></script>
<script src="<?= e(asset_url('/assets/js/site.js')) ?>" defer></script>
</head>
<body class="public">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="pub-site-head">
<div class="psh-top"><div class="psh-in">
<a class="psh-brand" href="/">
<img class="psh-logo" src="/assets/img/logo-complet.jpg" srcset="/assets/img/logo-complet.jpg 1x, /assets/img/logo-complet@2x.jpg 2x" alt="Mutuelle des Marins Marchands et Gens de Mer de Côte d'Ivoire, Maritime Oceans and Hospitality Services" width="118" height="104">
<span class="psh-name"><strong>Mutuelle des Marins Marchands et Gens de Mer de Côte d'Ivoire</strong><em>Un nouveau jour se lève</em></span>
</a>
<img class="psh-ship" src="/assets/img/home/navire-640.jpg" alt="" width="640" height="453">
<?php if ($contacts !== []): ?>
<address class="pub-reach psh-contacts">
<?php if (isset($contacts['contact_phone'])): ?><a href="<?= e('tel:' . preg_replace('~[^+0-9]~', '', $contacts['contact_phone'])) ?>"><?= ui_icon('phone') ?><span><?= e($contacts['contact_phone']) ?></span></a>
<?php endif; ?>
<?php if (isset($contacts['contact_email'])): ?><a href="<?= e('mailto:' . $contacts['contact_email']) ?>"><?= ui_icon('mail') ?><span><?= e($contacts['contact_email']) ?></span></a>
<?php endif; ?>
<?php if (isset($contacts['address'])): ?><span class="psh-addr"><?= ui_icon('map-pin') ?><span><?= e(plain(preg_replace('~\s+~', ' ', $contacts['address']))) ?></span></span>
<?php endif; ?>
</address>
<?php endif; ?>
<a class="psh-member psh-member-top" href="/espace/connexion"><?= ui_icon('users') ?><span>Espace Membre</span></a>
</div></div>
<div class="psh-bar"><div class="psh-in">
<?php if ($header !== []): ?>
<button type="button" class="pub-menu-btn psh-menu-btn" data-menu-toggle aria-controls="menu-principal" aria-expanded="false" aria-label="Ouvrir le menu"><?= ui_icon('menu') ?><span>Menu</span></button>
<nav class="pub-menu psh-menu" id="menu-principal" aria-label="Menu principal">
<ul>
<li><a href="/"><?= ui_icon('home') ?><span>Accueil</span></a></li>
<?php foreach ($header as $item): ?>
<li><?= $link($item) ?>
<?php if (!empty($item['children']) && is_array($item['children'])): ?>
<ul>
<?php foreach ($item['children'] as $child): ?><li><?= $link($child) ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</li>
<?php endforeach; ?>
<li><a href="/actualites">Actualités</a></li>
<li><a href="/documents">Documents</a></li>
</ul>
</nav>
<?php elseif (!empty($site['adhesion'])): ?>
<a class="btn btn-primary pub-cta-top" href="<?= e((string) $site['adhesion']) ?>"><span>Adhésion</span></a>
<?php endif; ?>
<a class="psh-search" href="/recherche" aria-label="Rechercher sur le site"><?= ui_icon('search') ?></a>
<a class="psh-member" href="/espace/connexion"><?= ui_icon('users') ?><span>Espace Membre</span></a>
</div></div>
</header>
<div class="flag" aria-hidden="true"><i class="flag-orange"></i><i class="flag-white"></i><i class="flag-green"></i></div>
<main id="contenu" tabindex="-1">
<?= $content ?>
</main>
<footer class="pub-sfoot">
<div class="psf-in">
<div class="psf-brand">
<img src="/assets/img/emblem-80.png" alt="" width="72" height="72">
<p class="psf-name">MMMGCI</p>
<p>Mutuelle des Marins Marchands et Gens de Mer de Côte d'Ivoire</p>
<p class="psf-motto">Un nouveau jour se lève</p>
</div>
<?php if ($footer !== []): ?>
<nav class="psf-col" aria-label="Pied de page">
<h2>Liens utiles</h2>
<ul>
<?php foreach ($footer as $item): ?><li><?= $link($item) ?></li>
<?php endforeach; ?>
</ul>
</nav>
<?php endif; ?>
<?php if ($contacts !== []): ?>
<address class="psf-col pub-contacts">
<h2>Contactez-nous</h2>
<?php if (isset($contacts['address'])): ?><p><?= e_lines($contacts['address']) ?></p>
<?php endif; ?>
<?php if (isset($contacts['contact_phone'])): ?><p><a href="<?= e('tel:' . preg_replace('~[^+0-9]~', '', $contacts['contact_phone'])) ?>"><?= e($contacts['contact_phone']) ?></a></p>
<?php endif; ?>
<?php if (isset($contacts['contact_email'])): ?><p><a href="<?= e('mailto:' . $contacts['contact_email']) ?>"><?= e($contacts['contact_email']) ?></a></p>
<?php endif; ?>
<?php $nets = array_filter(\App\Modules\Site\Vitrine::SOCIALS, static fn (string $k): bool => isset($contacts[$k]), ARRAY_FILTER_USE_KEY); ?>
<?php foreach ($nets as $k => $label): ?><p><?php if (preg_match('~^https://~i', $contacts[$k])): ?><a href="<?= e($contacts[$k]) ?>" rel="noopener noreferrer"><?= e($label) ?></a><?php else: ?><?= e($label) ?> : <?= e($contacts[$k]) ?><?php endif; ?></p>
<?php endforeach; ?>
</address>
<?php endif; ?>
</div>
<?php if (!empty($imageCredits)): ?><p class="pub-credits"><?= e($imageCredits) ?></p>
<?php endif; ?>
<nav class="pub-bottomnav" aria-label="Navigation rapide">
<a href="/"><?= ui_icon('home') ?><span>Accueil</span></a>
<?php if (!empty($site['adhesion'])): ?><a href="<?= e((string) $site['adhesion']) ?>"><?= ui_icon('user-plus') ?><span>Adhésion</span></a>
<?php endif; ?>
<a href="/actualites"><?= ui_icon('calendar') ?><span>Actualités</span></a>
<a href="/documents"><?= ui_icon('file') ?><span>Documents</span></a>
<a href="/contact"><?= ui_icon('mail') ?><span>Contact</span></a>
</nav>
<p class="psf-legal">© <?= e(date('Y')) ?> Mutuelle des Marins Marchands et Gens de Mer de Côte d'Ivoire — Tous droits réservés.</p>
</footer>
</body>
</html>
