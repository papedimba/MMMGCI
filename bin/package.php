<?php
declare(strict_types=1);

// Archive installable : php bin/package.php [version]  → dist/mmmgci-<version>.zip (sans tests, docs de développement, vendor ni .git).
// Un « code d'installation » aléatoire est mis dans l'archive (storage/install.code) et affiché ici : il sert à l'installateur web.
$root = dirname(__DIR__);
$version = $argv[1] ?? gmdate('Ymd');
if (!preg_match('/^[A-Za-z0-9._-]{1,30}$/', $version)) {
    fwrite(STDERR, "Version invalide.\n");
    exit(2);
}
$include = ['app', 'bin', 'database', 'public', 'routes', '.htaccess', '.env.example', 'README.md', 'composer.json'];
$skip = '#(^|/)(\.git|\.superpowers|\.phpunit\.cache|\.impeccable|\.taste-skill)(/|$)|^bin/(make-emblem\.sh|dev-db)$|^public/media/.+|^storage/#';
@mkdir($root . '/dist', 0755, true);
$out = "$root/dist/mmmgci-$version.zip";
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Archive impossible à créer.\n");
    exit(1);
}
foreach ($include as $item) {
    $path = "$root/$item";
    if (is_file($path)) {
        $zip->addFile($path, $item);
        continue;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = substr($f->getPathname(), strlen($root) + 1);
        if ($f->isFile() && !preg_match($skip, $rel)) {
            $zip->addFile($f->getPathname(), $rel);
        }
    }
}
foreach (['storage/cache', 'storage/logs', 'storage/uploads/private', 'storage/backups', 'public/media'] as $d) {
    $zip->addFromString("$d/.gitkeep", '');
}
if (is_file("$root/public/media/.htaccess")) {
    $zip->addFile("$root/public/media/.htaccess", 'public/media/.htaccess');
}
$code = bin2hex(random_bytes(16));
$zip->addFromString('storage/install.code', $code . "\n");
$zip->close();
echo "Archive : $out\nCode d'installation (à saisir dans l'installateur, à garder privé) : $code\n";
