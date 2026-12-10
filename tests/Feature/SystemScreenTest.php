<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AdminTestCase;

/** Sauvegardes, mise à jour et mode maintenance depuis l'administration (L13). */
final class SystemScreenTest extends AdminTestCase
{
    private string $flag;

    protected function setUp(): void
    {
        $this->flag = sys_get_temp_dir() . '/mmmgci-maint-' . bin2hex(random_bytes(4));
        $this->overrides['maintenance_flag'] = $this->flag;
        parent::setUp();
    }

    protected function tearDown(): void
    {
        @unlink($this->flag);
        parent::tearDown();
    }

    public function test_only_super_admin_holds_system_manage(): void
    {
        $holders = array_column($this->db->fetchAll("SELECT r.name FROM roles r JOIN role_permissions rp ON rp.role_id = r.id JOIN permissions p ON p.id = rp.permission_id WHERE p.name = 'system.manage'"), 'name');
        $this->assertSame(['super_admin'], $holders);
    }

    public function test_screen_and_actions_need_the_permission(): void
    {
        $this->actingAs($this->createUser('gest-' . bin2hex(random_bytes(3)) . '@x.test', ['gest_adherents']));
        foreach ([['GET', '/admin/systeme'], ['POST', '/admin/systeme/sauvegarde'], ['POST', '/admin/systeme/maintenance'], ['POST', '/admin/systeme/migrations'],
            ['GET', '/admin/systeme/sauvegardes/mmmgci-20260101-000000.sql.enc']] as [$m, $p]) {
            $this->assertSame(403, $this->request($m, $p)->status(), "$m $p");
        }
    }

    public function test_screen_shows_state_and_backup_without_passphrase_is_refused(): void
    {
        $this->actingAs($this->createUser('sup-' . bin2hex(random_bytes(3)) . '@x.test', ['super_admin']));
        $res = $this->request('GET', '/admin/systeme');
        $this->assertSame(200, $res->status());
        $this->assertStringContainsString('aucune migration en attente', $res->body());
        $this->assertSame(302, $this->request('POST', '/admin/systeme/sauvegarde')->status());
        $this->assertSame(0, (int) $this->db->fetchValue("SELECT COUNT(*) FROM audit_logs WHERE action = 'system.backup_run'"), 'aucune sauvegarde sans phrase secrète');
        $this->assertSame(404, $this->request('GET', '/admin/systeme/sauvegardes/..%2F.env')->status());
    }

    public function test_maintenance_blocks_public_and_espace_but_not_admin(): void
    {
        $this->actingAs($this->createUser('sup2-' . bin2hex(random_bytes(3)) . '@x.test', ['super_admin']));
        $this->assertSame(302, $this->request('POST', '/admin/systeme/maintenance', ['etat' => 'on'])->status());
        $this->assertFileExists($this->flag);
        $pub = $this->request('GET', '/');
        $this->assertSame(503, $pub->status());
        $this->assertSame('900', $pub->headers()['Retry-After']);
        $this->assertSame(503, $this->request('GET', '/espace/connexion')->status());
        $this->assertSame(200, $this->request('GET', '/admin/systeme')->status(), 'l\'administration reste ouverte');
        $this->request('POST', '/admin/systeme/maintenance', ['etat' => 'off']);
        $this->assertFileDoesNotExist($this->flag);
        $this->assertNotSame(503, $this->request('GET', '/')->status());
    }
}
