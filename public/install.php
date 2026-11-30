<?php
declare(strict_types=1);

// Installateur web (sans SSH) : voir README § Installation sur l'hébergement. Une fois installé, cette page répond « déjà installé » et ne fait plus rien.
require_once __DIR__ . '/../app/autoload.php';
require_once __DIR__ . '/../app/helpers.php';
date_default_timezone_set('Africa/Abidjan');

use App\Modules\System\Installer;

header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$inst = new Installer(dirname(__DIR__));
$state = $inst->state();
$error = null;
$done = null;
$in = [];
if ($state === 'ready' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = array_map(static fn ($v): string => is_string($v) ? $v : '', $_POST);
    try {
        $done = $inst->install($in);
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Installation en échec : ' . get_class($e));
        $error = 'L\'installation a échoué : voir storage/logs/app.log. Si la base a été modifiée, videz-la avant de recommencer.';
    }
}
$h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$field = static fn (string $n, string $l, string $t = 'text', string $hint = ''): string => '<p><label for="' . $n . '">' . $h($l) . '</label><br><input class="control" id="' . $n . '" name="' . $n . '" type="' . $t . '" value="'
    . ($t === 'password' ? '' : $h($in[$n] ?? '')) . '" autocomplete="off" required>' . ($hint !== '' ? '<br><small>' . $h($hint) . '</small>' : '') . '</p>';
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Installation — MMMGCI</title><link rel="stylesheet" href="/assets/css/tokens.css"><link rel="stylesheet" href="/assets/css/base.css"><link rel="stylesheet" href="/assets/css/components.css"></head>
<body><main style="max-width:40rem;margin:2rem auto;padding:0 1rem">
<h1>Installation de la plateforme MMMGCI</h1>
<?php if ($state === 'locked'): ?>
<p>La plateforme est déjà installée. Cette page ne fait plus rien.</p>
<?php elseif ($state === 'no_package'): ?>
<p>Ce dossier n'est pas un paquet d'installation (fichier <code>storage/install.code</code> absent). Utilisez l'archive produite par <code>php bin/package.php</code>.</p>
<?php elseif ($done !== null): ?>
<p><strong>Installation terminée.</strong> Notez ces informations <strong>maintenant</strong> : elles ne seront plus jamais affichées.</p>
<ul><li>Administrateur : <?= $h($done['admin_email']) ?></li><li>Mot de passe provisoire : <code><?= $h($done['admin_password']) ?></code> (à changer dès la première connexion)</li>
<li>Phrase secrète des sauvegardes (aussi dans <code>.env</code>, <code>BACKUP_PASSPHRASE</code>) : <code><?= $h($done['backup_passphrase']) ?></code> — gardez-la <strong>hors du serveur</strong>.</li></ul>
<p>Dernière étape : ajoutez la tâche planifiée cPanel (toutes les 5 minutes) <code>php /chemin/du/projet/bin/cron.php</code>, puis <a href="/admin/connexion">connectez-vous</a>.</p>
<?php else: ?>
<?php if ($error !== null): ?><p role="alert"><strong>Erreur :</strong> <?= $h($error) ?></p><?php endif; ?>
<h2>Prérequis</h2><ul>
<?php foreach ($inst->prerequisites() as $p): ?><li><?= $p['ok'] ? 'OK' : 'MANQUANT' ?> — <?= $h($p['label']) ?> <?= $h($p['detail']) ?></li><?php endforeach; ?>
</ul>
<form method="post" action="/install.php">
<h2>Installation</h2>
<?= $field('code', 'Code d\'installation', 'password', 'Contenu du fichier storage/install.code du paquet (affiché lors de l\'empaquetage).') ?>
<?= $field('db_host', 'Serveur de la base de données', 'text', 'Souvent « localhost ».') ?>
<?= $field('db_port', 'Port', 'text') ?>
<?= $field('db_name', 'Nom de la base (vide, créée dans cPanel)') ?>
<?= $field('db_user', 'Utilisateur de la base') ?>
<?= $field('db_pass', 'Mot de passe de la base', 'password') ?>
<?= $field('app_url', 'Adresse du site', 'text', 'Par exemple https://mmmgci.ci (sans / final).') ?>
<?= $field('mail_from', 'Adresse d\'expédition des e-mails', 'email') ?>
<?= $field('admin_name', 'Nom complet de l\'administrateur') ?>
<?= $field('admin_email', 'Adresse e-mail de l\'administrateur', 'email') ?>
<p><label for="seed">Contenu de départ du site (11 pages et menus du cahier des charges, non encore adopté : à relire)</label><br>
<select class="control" id="seed" name="seed"><option value="publie">Créer et publier le site tout de suite</option><option value="brouillon">Créer en brouillon (à relire puis publier)</option><option value="non">Ne rien créer</option></select></p>
<p><button class="btn btn-primary" type="submit">Installer</button></p>
</form>
<?php endif; ?>
</main></body></html>
