<?php
declare(strict_types=1);

namespace App\Modules\System;

use App\Core\Audit;
use App\Core\Config;
use App\Core\Database;
use App\Core\Gate;
use App\Core\Migrator;
use App\Modules\Users\FirstAdmin;
use App\Modules\Users\UserService;
use DomainException;
use PDOException;

/**
 * Installation sans SSH (public/install.php). Garde-fous : refus si storage/installed.lock existe ; le « code d'installation » (storage/install.code, tiré au hasard à
 * l'empaquetage et jamais présent dans un dépôt de développement) est exigé ; refus si la base contient déjà des tables ; verrou posé et code supprimé à la fin.
 */
final class Installer
{
    public function __construct(private string $root)
    {
    }

    public function locked(): bool
    {
        return is_file("{$this->root}/storage/installed.lock");
    }

    /** @return 'locked'|'no_package'|'ready' */
    public function state(): string
    {
        return $this->locked() ? 'locked' : (is_file("{$this->root}/storage/install.code") ? 'ready' : 'no_package');
    }

    /** @return list<array{label: string, ok: bool, detail: string}> */
    public function prerequisites(): array
    {
        $w = static fn (string $d): bool => is_dir($d) && is_writable($d);
        $out = [['label' => 'PHP 8.2 ou plus récent', 'ok' => PHP_VERSION_ID >= 80200, 'detail' => PHP_VERSION]];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'json', 'zip', 'fileinfo', 'gd'] as $e) {
            $out[] = ['label' => "Extension $e", 'ok' => extension_loaded($e), 'detail' => extension_loaded($e) ? 'présente' : 'absente'];
        }
        $out[] = ['label' => 'Dossier storage/ modifiable', 'ok' => $w("{$this->root}/storage"), 'detail' => ''];
        $out[] = ['label' => 'Dossier racine modifiable (création du fichier .env)', 'ok' => $w($this->root) || is_file("{$this->root}/.env"), 'detail' => ''];
        return $out;
    }

    /**
     * @param array<string,string> $in code, db_host, db_port, db_name, db_user, db_pass, app_url, admin_email, admin_name, mail_from
     * @return array{admin_email: string, admin_password: string, backup_passphrase: string}
     * @throws DomainException message à montrer tel quel
     */
    public function install(array $in): array
    {
        if ($this->state() !== 'ready') {
            throw new DomainException($this->locked() ? 'Déjà installé.' : 'Paquet d\'installation incomplet : le fichier storage/install.code manque.');
        }
        if (!hash_equals(trim((string) file_get_contents("{$this->root}/storage/install.code")), trim($in['code'] ?? ''))) {
            usleep(500000);
            throw new DomainException('Code d\'installation incorrect (fichier storage/install.code du paquet).');
        }
        foreach ($this->prerequisites() as $p) {
            if (!$p['ok'] && !in_array($p['label'], ['Extension gd', 'Extension zip'], true)) {
                throw new DomainException("Prérequis manquant : {$p['label']}.");
            }
        }
        $email = trim($in['admin_email'] ?? '');
        $name = trim($in['admin_name'] ?? '');
        $url = rtrim(trim($in['app_url'] ?? ''), '/');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !preg_match('#^https?://[^/\s]+$#i', $url)) {
            throw new DomainException('Renseignez une adresse e-mail valide, le nom de l\'administrateur et l\'adresse du site (https://…).');
        }
        foreach (['db_host', 'db_name', 'db_user'] as $k) {
            if (trim($in[$k] ?? '') === '' || preg_match('/[\r\n]/', $in[$k])) {
                throw new DomainException('Renseignez le serveur, le nom, l\'utilisateur et le mot de passe de la base de données.');
            }
        }
        $values = ['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_URL' => $url, 'APP_KEY' => 'base64:' . base64_encode(random_bytes(32)),
            'DB_HOST' => trim($in['db_host']), 'DB_PORT' => trim($in['db_port'] ?? '') ?: '3306', 'DB_NAME' => trim($in['db_name']), 'DB_USER' => trim($in['db_user']),
            'DB_PASS' => (string) ($in['db_pass'] ?? ''), 'MAIL_FROM' => trim($in['mail_from'] ?? ''), 'MAIL_DRIVER' => 'mail',
            'BACKUP_PASSPHRASE' => bin2hex(random_bytes(16)), 'BACKUP_KEEP' => '7'];
        foreach ($values as $v) {
            if (preg_match('/[\r\n"\']/', $v)) {
                throw new DomainException('Un champ contient un caractère interdit (retour à la ligne ou guillemet).');
            }
        }
        try {
            $db = Database::connect(new Config($values));
        } catch (PDOException) {
            throw new DomainException('Connexion à la base impossible : vérifiez le serveur, le nom, l\'utilisateur et le mot de passe.');
        }
        if ((int) $db->fetchValue('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()') > 0) {
            throw new DomainException('La base de données n\'est pas vide : utilisez une base neuve (une installation existante se met à jour depuis l\'écran Système).');
        }
        $env = '';
        foreach ($values as $k => $v) {
            $env .= "$k=$v\n";
        }
        $env .= "SESSION_IDLE_MINUTES=30\nUPLOAD_MAX_MB=5\n";
        if (file_put_contents("{$this->root}/.env", $env, LOCK_EX) === false) {
            throw new DomainException('Impossible d\'écrire le fichier .env : vérifiez les droits du dossier.');
        }
        chmod("{$this->root}/.env", 0640);
        (new Migrator($db, "{$this->root}/database/migrations"))->migrate();
        $config = new Config($values);
        $users = new UserService($db, new Audit($db, (string) $config->get('APP_KEY')), new Gate($db));
        [$code, $msg] = (new FirstAdmin($users, $db))->run([$email, $name]);
        if ($code !== 0 || !preg_match('/notez-le maintenant\) : (\S+)/', $msg, $m)) {
            throw new DomainException($code !== 0 ? $msg : 'Création de l\'administrateur impossible.');
        }
        $seed = $in['seed'] ?? 'non';
        if (in_array($seed, ['brouillon', 'publie'], true)) {
            try {
                $adminId = (int) $db->fetchValue('SELECT id FROM users WHERE email = ?', [$email]);
                $audit = new Audit($db, (string) $config->get('APP_KEY'));
                $gate = new Gate($db);
                $pages = new \App\Modules\Cms\PageService($db, $audit, $gate);
                $content = new \App\Modules\Site\ContentSeed($db, $pages, new \App\Modules\Cms\MenuService($db, $audit, $gate, $pages), $gate);
                $seed === 'publie' ? $content->runAndPublish($adminId) : $content->run($adminId);
            } catch (\Throwable $e) {
                error_log('Contenu de départ non créé à l\'installation : ' . get_class($e)); // à créer ensuite depuis Site web › Pages
            }
        }
        file_put_contents("{$this->root}/storage/installed.lock", gmdate('c') . "\n");
        @unlink("{$this->root}/storage/install.code");
        return ['admin_email' => $email, 'admin_password' => $m[1], 'backup_passphrase' => $values['BACKUP_PASSPHRASE']];
    }
}
