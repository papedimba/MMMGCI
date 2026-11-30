<?php
declare(strict_types=1);

// Unique entrée cron cPanel (toutes les 5 minutes) : php /chemin/bin/cron.php
$config = require dirname(__DIR__) . '/app/init.php';
$db = App\Core\Database::connect($config);
$scheduler = new App\Core\Scheduler($db);
// Les lots suivants enregistrent ici leurs tâches : $scheduler->register('nom', 60, fn () => ...);
App\Modules\Auth\AuthMaintenance::register($scheduler, $db);
App\Modules\Contributions\CallService::register($scheduler, $db, new App\Core\Audit($db, (string) $config->get('APP_KEY')));
App\Modules\Cms\CmsScheduler::register($scheduler, $db, new App\Core\Audit($db, (string) $config->get('APP_KEY')));
// Pièces de demandes d'adhésion en ligne abandonnées (plus de 6 h, ApplyFlow::DRAFT_TTL_HOURS, jamais envoyées) : disque privé seulement (chemin résolu par Uploads).
App\Modules\Site\ApplyFlow::register($scheduler, $db, new App\Core\Uploads($db, dirname(__DIR__) . '/storage/uploads/private', dirname(__DIR__) . '/public/media',
    max(1, (int) $config->get('UPLOAD_MAX_MB', 5)) * 1048576));

// Espace adhérent : e-mail « un message vous attend » (une fois par adhérent, sans aucune donnée personnelle dans le texte).
$scheduler->register('espace.mail_messages', 5, static fn () => (new App\Modules\Espace\MemberMessages($db, new App\Modules\Auth\LinkMailer(
    static fn () => App\Core\Mailer::fromConfig($config), (string) $config->get('APP_URL', ''), !in_array($config->get('APP_ENV', 'production'), ['local', 'testing'], true))))->mailPending());

// Sauvegarde chiffrée de nuit (base + pièces) : seulement si BACKUP_PASSPHRASE est renseignée ; les 7 dernières sont gardées (BACKUP_KEEP).
$scheduler->register('system.backup', 1440, static function () use ($db, $config): void {
    if (mb_strlen((string) $config->get('BACKUP_PASSPHRASE', '')) < 16) {
        throw new RuntimeException('BACKUP_PASSPHRASE absente ou trop courte : aucune sauvegarde faite.');
    }
    (new App\Modules\System\BackupService($db, dirname(__DIR__), dirname(__DIR__) . '/storage/backups', (string) $config->get('BACKUP_PASSPHRASE'), max(1, (int) $config->get('BACKUP_KEEP', 7))))->run();
});

$results = $scheduler->run(time());
foreach ($results as $task => $status) {
    echo "$task: $status\n";
}
exit(in_array('failed', $results, true) ? 1 : 0);
