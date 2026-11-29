<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\System\Installer;
use DomainException;
use Tests\DatabaseTestCase;

/** Installateur web (L13) : garde-fous et installation complète sur une base vide. */
final class InstallerTest extends DatabaseTestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . '/mmmgci-inst-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/storage', 0750, true);
        symlink(dirname(__DIR__, 2) . '/database', $this->root . '/database');
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
        parent::tearDown();
    }

    private function input(array $o = []): array
    {
        $env = \App\Core\Env::load(dirname(__DIR__, 2) . '/.env');
        return $o + ['code' => 'CODE-OK', 'db_host' => $env['DB_HOST'] ?? '127.0.0.1', 'db_port' => $env['DB_PORT'] ?? '3306', 'db_name' => $env['DB_TEST_NAME'] ?? 'mmmgci_test',
            'db_user' => $env['DB_USER'] ?? '', 'db_pass' => $env['DB_PASS'] ?? '', 'app_url' => 'https://mmmgci.test', 'admin_email' => 'root@mmmgci.test', 'admin_name' => 'Admin Test', 'mail_from' => 'noreply@mmmgci.test'];
    }

    private function wipe(): void
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($this->db->fetchAll("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'") as $r) {
            $this->db->query('DROP TABLE `' . $r['t'] . '`');
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    public function test_refuses_without_package_code_wrong_code_and_when_locked(): void
    {
        $inst = new Installer($this->root);
        $this->assertSame('no_package', $inst->state());
        try { $inst->install($this->input()); $this->fail(); } catch (DomainException $e) { $this->assertStringContainsString('install.code', $e->getMessage()); }
        file_put_contents($this->root . '/storage/install.code', "CODE-OK\n");
        $this->assertSame('ready', $inst->state());
        try { $inst->install($this->input(['code' => 'FAUX'])); $this->fail(); } catch (DomainException $e) { $this->assertStringContainsString('incorrect', $e->getMessage()); }
        $this->assertFileDoesNotExist($this->root . '/.env');
        touch($this->root . '/storage/installed.lock');
        $this->assertSame('locked', $inst->state());
        $this->expectException(DomainException::class);
        $inst->install($this->input());
    }

    public function test_refuses_a_non_empty_database_and_writes_nothing(): void
    {
        file_put_contents($this->root . '/storage/install.code', 'CODE-OK');
        try {
            (new Installer($this->root))->install($this->input());
            $this->fail('base non vide');
        } catch (DomainException $e) {
            $this->assertStringContainsString('pas vide', $e->getMessage());
        }
        $this->assertFileDoesNotExist($this->root . '/.env');
        $this->assertFileExists($this->root . '/storage/install.code');
    }

    public function test_full_install_on_empty_database_creates_env_admin_and_lock(): void
    {
        file_put_contents($this->root . '/storage/install.code', 'CODE-OK');
        $this->wipe();
        $r = (new Installer($this->root))->install($this->input(['seed' => 'publie']));
        $this->assertGreaterThanOrEqual(10, (int) $this->db->fetchValue("SELECT COUNT(*) FROM cms_pages WHERE status = 'publie'"), 'le site de départ est publié à l\'installation');
        $this->assertSame('root@mmmgci.test', $r['admin_email']);
        $this->assertGreaterThanOrEqual(16, strlen($r['backup_passphrase']));
        $env = (string) file_get_contents($this->root . '/.env');
        $this->assertStringContainsString('APP_KEY=base64:', $env);
        $this->assertStringContainsString('APP_DEBUG=false', $env);
        $this->assertSame('0640', substr(sprintf('%o', fileperms($this->root . '/.env')), -4));
        $this->assertFileExists($this->root . '/storage/installed.lock');
        $this->assertFileDoesNotExist($this->root . '/storage/install.code');
        $this->assertSame(1, (int) $this->db->fetchValue("SELECT COUNT(*) FROM users WHERE email = 'root@mmmgci.test'"));
        $this->assertSame('locked', (new Installer($this->root))->state());
    }
}
