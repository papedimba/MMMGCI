<?php
declare(strict_types=1);

// Restauration depuis la ligne de commande : php bin/restore.php --force <mmmgci-...sql.enc> [<mmmgci-...files.enc>]
// REMPLACE toute la base (et les pièces). Phrase secrète : BACKUP_PASSPHRASE du fichier .env (la même que lors de la sauvegarde).
$config = require dirname(__DIR__) . '/app/init.php';
$args = array_slice($argv, 1);
if (!in_array('--force', $args, true) || count($args) < 2) {
    fwrite(STDERR, "Usage : php bin/restore.php --force <sauvegarde.sql.enc> [<sauvegarde.files.enc>]\nCette commande REMPLACE toute la base de données. Faites d'abord une copie de l'existant.\n");
    exit(2);
}
$files = array_values(array_filter($args, static fn (string $a): bool => $a !== '--force'));
$db = App\Core\Database::connect($config);
$svc = new App\Modules\System\BackupService($db, dirname(__DIR__), sys_get_temp_dir(), (string) $config->get('BACKUP_PASSPHRASE', ''));
foreach ($files as $f) {
    $tmp = tempnam(sys_get_temp_dir(), 'rst');
    try {
        $svc->decryptFile($f, $tmp);
        echo basename($f) . ' : ' . (str_ends_with($f, '.sql.enc') ? $svc->restoreSql($tmp) . " instructions rejouées\n" : $svc->restoreFiles($tmp) . " fichiers restaurés\n");
    } finally {
        @unlink($tmp);
    }
}
