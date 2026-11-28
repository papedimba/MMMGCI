<?php
declare(strict_types=1);

// Sauvegarde chiffrée à la demande : php bin/backup.php (la tâche planifiée « system.backup » le fait chaque nuit).
$config = require dirname(__DIR__) . '/app/init.php';
$db = App\Core\Database::connect($config);
$names = (new App\Modules\System\BackupService($db, dirname(__DIR__), dirname(__DIR__) . '/storage/backups', (string) $config->get('BACKUP_PASSPHRASE', ''), max(1, (int) $config->get('BACKUP_KEEP', 7))))->run();
echo implode("\n", $names) . "\n";
