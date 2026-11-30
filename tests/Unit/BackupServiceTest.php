<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\System\BackupService;
use RuntimeException;
use Tests\DatabaseTestCase;

final class BackupServiceTest extends DatabaseTestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . '/mmmgci-bk-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/storage/uploads/private', 0750, true);
        file_put_contents($this->root . '/storage/uploads/private/p.pdf', 'PIECE-SECRETE');
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
        parent::tearDown();
    }

    private function svc(string $pass = 'phrase secrete longue 2026', int $keep = 7): BackupService
    {
        return new BackupService($this->db, $this->root, $this->root . '/bk', $pass, $keep);
    }

    public function test_refuses_without_a_strong_passphrase(): void
    {
        $this->expectException(RuntimeException::class);
        $this->svc('court')->run();
    }

    public function test_backup_is_encrypted_and_round_trips_with_tamper_detection(): void
    {
        $names = $this->svc()->run(1_700_000_000);
        $enc = $this->root . '/bk/' . $names[0];
        $this->assertStringNotContainsString('INSERT INTO', (string) file_get_contents($enc));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($enc)), -4));
        $plain = $this->root . '/plain.sql';
        $this->svc()->decryptFile($enc, $plain);
        $this->assertStringContainsString('CREATE TABLE `members`', (string) file_get_contents($plain));
        foreach (['mauvaise phrase' => fn () => $this->svc('une autre phrase secrete 99')->decryptFile($enc, $this->root . '/x1')] as $label => $fn) {
            try { $fn(); $this->fail($label); } catch (RuntimeException) { $this->assertFileDoesNotExist($this->root . '/x1'); }
        }
        $bytes = (string) file_get_contents($enc);
        file_put_contents($this->root . '/flip.enc', substr($bytes, 0, 100) . chr(ord($bytes[100]) ^ 1) . substr($bytes, 101));
        file_put_contents($this->root . '/cut.enc', substr($bytes, 0, -5));
        foreach (['flip', 'cut'] as $f) {
            try { $this->svc()->decryptFile($this->root . "/$f.enc", $this->root . '/x2'); $this->fail($f); } catch (RuntimeException) { $this->assertTrue(true); }
        }
    }

    public function test_multi_chunk_file_round_trips_and_truncation_on_a_chunk_boundary_is_refused(): void
    {
        $in = $this->root . '/big.bin';
        file_put_contents($in, random_bytes(2 * 1048576 + 17));
        $svc = $this->svc();
        $svc->encryptFile($in, $this->root . '/big.enc');
        $svc->decryptFile($this->root . '/big.enc', $this->root . '/big.out');
        $this->assertFileEquals($in, $this->root . '/big.out');
        $enc = (string) file_get_contents($this->root . '/big.enc');
        $firstChunk = 25 + 32 + 1048576; // en-tête + (longueur, iv, tag) + 1 Mio chiffré
        file_put_contents($this->root . '/part.enc', substr($enc, 0, $firstChunk));
        $this->expectException(RuntimeException::class);
        $svc->decryptFile($this->root . '/part.enc', $this->root . '/part.out');
    }

    public function test_restore_brings_back_data_and_files(): void
    {
        $this->db->query("UPDATE settings SET `value` = '\"AVANT\"' WHERE `group` = 'espace' AND `key` = 'activation_code_days'");
        $svc = $this->svc();
        $names = $svc->run();
        $this->db->query("UPDATE settings SET `value` = '\"APRES\"' WHERE `group` = 'espace' AND `key` = 'activation_code_days'");
        $this->db->query("DELETE FROM permissions WHERE name = 'espace.accounts.reset'");
        unlink($this->root . '/storage/uploads/private/p.pdf');
        $svc->decryptFile($this->root . '/bk/' . $names[0], $this->root . '/r.sql');
        $svc->decryptFile($this->root . '/bk/' . $names[1], $this->root . '/r.zip');
        $this->assertGreaterThan(100, $svc->restoreSql($this->root . '/r.sql'));
        $this->assertSame(1, $svc->restoreFiles($this->root . '/r.zip'));
        $this->assertSame('"AVANT"', $this->db->fetchValue("SELECT `value` FROM settings WHERE `group` = 'espace' AND `key` = 'activation_code_days'"));
        $this->assertSame(1, (int) $this->db->fetchValue("SELECT COUNT(*) FROM permissions WHERE name = 'espace.accounts.reset'"));
        $this->assertSame('PIECE-SECRETE', file_get_contents($this->root . '/storage/uploads/private/p.pdf'));
    }

    public function test_rotation_keeps_the_latest_and_download_names_are_strict(): void
    {
        $svc = $this->svc('phrase secrete longue 2026', 2);
        foreach ([1_700_000_000, 1_700_000_100, 1_700_000_200] as $t) {
            $svc->run($t);
        }
        $this->assertCount(4, $svc->list());
        $name = $svc->list()[0]['name'];
        $this->assertNotNull($svc->path($name));
        foreach (['../.env', 'mmmgci-20230101-000000.sql.enc/../../x', 'x.enc', ''] as $bad) {
            $this->assertNull($svc->path($bad));
        }
    }
}
