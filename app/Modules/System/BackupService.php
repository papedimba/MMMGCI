<?php
declare(strict_types=1);

namespace App\Modules\System;

use App\Core\Database;
use RuntimeException;
use ZipArchive;

/**
 * Sauvegarde chiffrée sans outil externe (hébergement mutualisé) : copie SQL de toute la base + archive des pièces et de la médiathèque.
 * Chiffrement AES-256-GCM par blocs de 1 Mio (clé dérivée de BACKUP_PASSPHRASE par PBKDF2), authentifié bloc par bloc, ordre et fin du fichier compris :
 * un fichier modifié, tronqué ou réordonné est refusé. Sans la phrase secrète, aucune restauration n'est possible : la conserver ailleurs que sur le serveur.
 */
final class BackupService
{
    private const MAGIC = "MMMGCIBK1";
    private const CHUNK = 1048576;
    private const NAME = '/^mmmgci-\d{8}-\d{6}\.(sql|files)\.enc$/';

    public function __construct(private Database $db, private string $root, private string $dir, private string $passphrase, private int $keep = 7)
    {
    }

    /** @return list<string> noms des fichiers créés */
    public function run(?int $now = null): array
    {
        if (mb_strlen($this->passphrase) < 16) {
            throw new RuntimeException('BACKUP_PASSPHRASE (16 caractères au moins) est obligatoire dans .env : aucune sauvegarde non chiffrée n\'est écrite.');
        }
        if (!is_dir($this->dir) && !mkdir($this->dir, 0700, true) && !is_dir($this->dir)) {
            throw new RuntimeException('Dossier de sauvegarde impossible à créer.');
        }
        $stamp = gmdate('Ymd-His', $now ?? time());
        $tmp = tempnam($this->dir, 'tmp');
        try {
            $this->dumpTo($tmp);
            $this->encryptFile($tmp, "{$this->dir}/mmmgci-$stamp.sql.enc");
            $this->zipFiles($tmp);
            $this->encryptFile($tmp, "{$this->dir}/mmmgci-$stamp.files.enc");
        } finally {
            @unlink($tmp);
        }
        $this->rotate();
        return ["mmmgci-$stamp.sql.enc", "mmmgci-$stamp.files.enc"];
    }

    /** @return list<array{name: string, size: int, at: int}> du plus récent au plus ancien */
    public function list(): array
    {
        $out = [];
        foreach (glob($this->dir . '/mmmgci-*.enc') ?: [] as $f) {
            if (preg_match(self::NAME, basename($f))) {
                $out[] = ['name' => basename($f), 'size' => (int) filesize($f), 'at' => (int) filemtime($f)];
            }
        }
        usort($out, static fn (array $a, array $b): int => strcmp($b['name'], $a['name']));
        return $out;
    }

    /** Chemin d'un fichier de sauvegarde par son nom exact (jamais de chemin fourni par l'utilisateur). */
    public function path(string $name): ?string
    {
        return preg_match(self::NAME, $name) && is_file("{$this->dir}/$name") ? "{$this->dir}/$name" : null;
    }

    /** Garde les $keep dernières sauvegardes (une base + ses pièces comptent pour une). */
    private function rotate(): void
    {
        $stamps = array_values(array_unique(array_map(static fn (array $f): string => substr($f['name'], 7, 15), $this->list())));
        foreach (array_slice($stamps, $this->keep) as $old) {
            foreach (["mmmgci-$old.sql.enc", "mmmgci-$old.files.enc"] as $n) {
                @unlink("{$this->dir}/$n");
            }
        }
    }

    /** Une instruction par ligne (les valeurs sont échappées sur une seule ligne) ; colonnes générées exclues. */
    private function dumpTo(string $file): void
    {
        $h = fopen($file, 'wb') ?: throw new RuntimeException('Écriture impossible.');
        fwrite($h, "-- MMMGCI sauvegarde " . gmdate('c') . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n");
        $pdo = $this->db->pdo();
        $tables = array_column($this->db->fetchAll("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name"), 't');
        foreach ($tables as $t) {
            $create = $this->db->fetch("SHOW CREATE TABLE `$t`");
            fwrite($h, "DROP TABLE IF EXISTS `$t`;\n" . str_replace(["\r", "\n"], ' ', (string) array_values($create)[1]) . ";\n");
            $cols = array_column($this->db->fetchAll("SELECT column_name AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND extra NOT LIKE '%GENERATED%' ORDER BY ordinal_position", [$t]), 'c');
            $list = '`' . implode('`,`', $cols) . '`';
            $stmt = $pdo->query("SELECT $list FROM `$t`");
            $batch = [];
            while (($row = $stmt->fetch(\PDO::FETCH_NUM)) !== false) {
                $batch[] = '(' . implode(',', array_map(static fn ($v): string => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) >= 200) {
                    fwrite($h, "INSERT INTO `$t` ($list) VALUES " . implode(',', $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch !== []) {
                fwrite($h, "INSERT INTO `$t` ($list) VALUES " . implode(',', $batch) . ";\n");
            }
        }
        fwrite($h, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($h);
    }

    private function zipFiles(string $file): void
    {
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Archive impossible à créer.');
        }
        $zip->addEmptyDir('.');
        foreach (['storage/uploads' => 'storage/uploads', 'public/media' => 'public/media'] as $src => $dst) {
            $base = "{$this->root}/$src";
            if (!is_dir($base)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS)) as $f) {
                if ($f->isFile() && $f->getFilename() !== '.gitkeep') {
                    $zip->addFile($f->getPathname(), $dst . substr($f->getPathname(), strlen($base)));
                }
            }
        }
        $zip->close();
    }

    public function encryptFile(string $in, string $out): void
    {
        $salt = random_bytes(16);
        $key = hash_pbkdf2('sha256', $this->passphrase, $salt, 100000, 32, true);
        $r = fopen($in, 'rb') ?: throw new RuntimeException('Lecture impossible.');
        $w = fopen($out, 'wb') ?: throw new RuntimeException('Écriture impossible.');
        chmod($out, 0600);
        fwrite($w, self::MAGIC . $salt);
        for ($n = 0; ; $n++) {
            $chunk = (string) fread($r, self::CHUNK);
            while (strlen($chunk) < self::CHUNK && !feof($r)) {
                $chunk .= (string) fread($r, self::CHUNK - strlen($chunk));
            }
            $last = feof($r);
            $iv = random_bytes(12);
            $enc = openssl_encrypt($chunk, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, pack('N', $n) . ($last ? 'F' : 'N'));
            fwrite($w, pack('N', strlen($enc)) . $iv . $tag . $enc);
            if ($last) {
                break;
            }
        }
        fclose($r);
        fclose($w);
    }

    /** @throws RuntimeException mauvaise phrase secrète, fichier modifié, tronqué ou réordonné */
    public function decryptFile(string $in, string $out): void
    {
        $r = fopen($in, 'rb') ?: throw new RuntimeException('Lecture impossible.');
        $head = (string) fread($r, strlen(self::MAGIC) + 16);
        if (!str_starts_with($head, self::MAGIC) || strlen($head) !== strlen(self::MAGIC) + 16) {
            throw new RuntimeException('Ce fichier n\'est pas une sauvegarde MMMGCI.');
        }
        $key = hash_pbkdf2('sha256', $this->passphrase, substr($head, strlen(self::MAGIC)), 100000, 32, true);
        $w = fopen($out, 'wb') ?: throw new RuntimeException('Écriture impossible.');
        $ok = false;
        for ($n = 0; ; $n++) {
            $hdr = (string) fread($r, 4 + 12 + 16);
            if (strlen($hdr) !== 32) {
                break;
            }
            $len = unpack('N', substr($hdr, 0, 4))[1];
            $enc = '';
            while (strlen($enc) < $len && !feof($r)) {
                $enc .= (string) fread($r, $len - strlen($enc));
            }
            $last = feof($r) || (fgetc($r) === false);
            if (!$last) {
                fseek($r, -1, SEEK_CUR);
            }
            $plain = strlen($enc) === $len ? openssl_decrypt($enc, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($hdr, 4, 12), substr($hdr, 16, 16), pack('N', $n) . ($last ? 'F' : 'N')) : false;
            if ($plain === false) {
                break;
            }
            fwrite($w, $plain);
            if ($last) {
                $ok = true;
                break;
            }
        }
        fclose($r);
        fclose($w);
        if (!$ok) {
            @unlink($out);
            throw new RuntimeException('Sauvegarde illisible : phrase secrète incorrecte, ou fichier modifié ou incomplet.');
        }
    }

    /** Rejoue une copie SQL déchiffrée : REMPLACE toutes les tables de la base courante. */
    public function restoreSql(string $sqlFile): int
    {
        $pdo = $this->db->pdo();
        $h = fopen($sqlFile, 'rb') ?: throw new RuntimeException('Lecture impossible.');
        $n = 0;
        while (($line = fgets($h)) !== false) {
            $line = rtrim($line, "\r\n");
            if ($line === '' || str_starts_with($line, '--')) {
                continue;
            }
            $pdo->exec($line);
            $n++;
        }
        fclose($h);
        return $n;
    }

    /** Remet les pièces et la médiathèque (chemins relatifs sûrs seulement). */
    public function restoreFiles(string $zipFile): int
    {
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) {
            throw new RuntimeException('Archive illisible.');
        }
        $n = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if ($name === './' || str_ends_with($name, '/')) {
                continue;
            }
            if (str_contains($name, '..') || !preg_match('#^(storage/uploads|public/media)/#', $name)) {
                throw new RuntimeException('Archive refusée : chemin inattendu.');
            }
            $dest = "{$this->root}/$name";
            if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0750, true) && !is_dir(dirname($dest))) {
                throw new RuntimeException('Dossier impossible à créer.');
            }
            file_put_contents($dest, (string) $zip->getFromIndex($i));
            chmod($dest, str_starts_with($name, 'public/media/') ? 0644 : 0640);
            $n++;
        }
        $zip->close();
        return $n;
    }
}
