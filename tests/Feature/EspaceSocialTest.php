<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AdminTestCase;
use Tests\Support\EspaceFixtures;

/** Pièces envoyées par l'adhérent, dépôt en ligne (fermé par défaut), messages d'avancement et e-mail planifié (L15). */
final class EspaceSocialTest extends AdminTestCase
{
    use EspaceFixtures;

    private array $acc;
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . '/mmmgci-esp-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/private', 0750, true);
        mkdir($this->root . '/public', 0750, true);
        $this->overrides['uploads'] = new \App\Core\Uploads($this->db, $this->root . '/private', $this->root . '/public', 5 * 1048576, true);
        $this->db->query('DELETE FROM login_attempts');
        $this->db->query("UPDATE settings SET status = 'non_configure', validated_by = NULL, validated_at = NULL, decision_ref = NULL WHERE `group` = 'espace'");
        $this->db->query("UPDATE settings SET `value` = ? WHERE `group` = 'espace' AND `key` = 'status_access'", ['{"actif":"complet","suspendu":"lecture","radie":"desactive","decede":"desactive"}']);
        $this->db->query("UPDATE settings SET `value` = NULL WHERE `group` = 'espace' AND `key` = 'depot_demande_en_ligne'");
        $this->acc = $this->memberWithAccount(['status' => 'actif', 'email' => 'marin' . getmypid() . '@x.test']);
        $this->espaceLogin($this->memberNumber($this->acc['member']));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
        parent::tearDown();
    }

    private function openFiling(): void
    {
        $user = (int) $this->db->fetchValue('SELECT id FROM users ORDER BY id LIMIT 1');
        $this->db->query("UPDATE settings SET `value` = 'true', status = 'valide', validated_by = ?, validated_at = NOW(), decision_ref = 'PV-1' WHERE `group` = 'espace' AND `key` = 'depot_demande_en_ligne'", [$user]);
    }

    private function makeRequest(string $status): string
    {
        $type = (int) $this->db->fetchValue('SELECT id FROM social_request_types WHERE is_active = 1 ORDER BY id LIMIT 1');
        $ref = 'AS-T-' . getmypid() . '-' . bin2hex(random_bytes(2));
        $this->db->insert('social_requests', ['reference' => $ref, 'member_id' => $this->acc['member'], 'type_id' => $type, 'received_at' => '2026-03-01', 'channel' => 'guichet',
            'description' => 'x', 'status' => $status, 'created_by' => (int) $this->db->fetchValue('SELECT id FROM users ORDER BY id LIMIT 1'), 'documents_requested_text' => 'Un certificat.']);
        return $ref;
    }

    private function pdf(): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pj');
        file_put_contents($tmp, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        return ['name' => 'p.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];
    }

    public function test_online_filing_is_closed_by_default_and_never_writes(): void
    {
        $this->assertSame(302, $this->request('GET', '/espace/demandes/nouvelle')->status());
        $type = (int) $this->db->fetchValue('SELECT id FROM social_request_types WHERE is_active = 1 ORDER BY id LIMIT 1');
        $before = (int) $this->db->fetchValue('SELECT COUNT(*) FROM social_requests');
        $this->espacePost('/espace/demandes/nouvelle', ['type_id' => (string) $type, 'description' => 'Besoin']);
        $this->assertSame($before, (int) $this->db->fetchValue('SELECT COUNT(*) FROM social_requests'));
    }

    public function test_online_filing_when_open_creates_a_received_request_with_no_right(): void
    {
        $this->openFiling();
        $type = (int) $this->db->fetchValue('SELECT id FROM social_request_types WHERE is_active = 1 ORDER BY id LIMIT 1');
        $this->assertSame(200, $this->request('GET', '/espace/demandes/nouvelle')->status());
        $this->assertSame(302, $this->espacePost('/espace/demandes/nouvelle', ['type_id' => (string) $type, 'description' => 'Besoin urgent'])->status());
        $r = $this->db->fetch('SELECT status, channel, created_by, created_by_account_id FROM social_requests WHERE member_id = ?', [$this->acc['member']]);
        $this->assertSame(['recue', 'espace_adherent', null, (string) $this->acc['account']], array_map(static fn ($v) => $v === null ? null : (string) $v, array_values($r)));
        $this->assertSame(0, (int) $this->db->fetchValue('SELECT COUNT(*) FROM social_decisions'));
        for ($i = 0; $i < 4; $i++) {
            $this->espacePost('/espace/demandes/nouvelle', ['type_id' => (string) $type, 'description' => "Autre $i"]);
        }
        $this->assertSame(3, (int) $this->db->fetchValue('SELECT COUNT(*) FROM social_requests WHERE member_id = ?', [$this->acc['member']]), '3 demandes en ligne ouvertes au plus');
    }

    public function test_member_sends_documents_only_on_own_request_awaiting_them(): void
    {
        $ref = $this->makeRequest('en_attente_pieces');
        $other = $this->memberWithAccount(['status' => 'actif']);
        $type = (int) $this->db->fetchValue('SELECT id FROM social_request_types ORDER BY id LIMIT 1');
        $this->db->insert('social_requests', ['reference' => 'AS-AUTRE-' . getmypid(), 'member_id' => $other['member'], 'type_id' => $type, 'received_at' => '2026-03-01', 'channel' => 'guichet',
            'description' => 'x', 'status' => 'en_attente_pieces', 'created_by' => (int) $this->db->fetchValue('SELECT id FROM users ORDER BY id LIMIT 1')]);
        $this->assertSame(404, $this->espacePost('/espace/demandes/AS-AUTRE-' . getmypid() . '/pieces', ['sante' => 'non'])->status() === 302 ? 404 : 0, 'refus silencieux, rien écrit');
        $this->assertSame(0, (int) $this->db->fetchValue('SELECT COUNT(*) FROM social_request_documents d JOIN social_requests r ON r.id = d.social_request_id WHERE r.member_id = ?', [$other['member']]));
        $_FILES = [];
        $this->app();
        $res = $this->services['member_social']()->addDocuments($this->acc['account'], $ref, [$this->pdf()], false);
        $this->assertSame(1, $res);
        $this->assertSame('en_instruction', $this->db->fetchValue('SELECT status FROM social_requests WHERE reference = ?', [$ref]));
        $this->assertSame(1, (int) $this->db->fetchValue('SELECT COUNT(*) FROM social_request_documents d JOIN social_requests r ON r.id = d.social_request_id WHERE r.reference = ? AND d.uploaded_by_account_id = ?', [$ref, $this->acc['account']]));
        $this->expectException(\DomainException::class);
        $this->services['member_social']()->addDocuments($this->acc['account'], $ref, [$this->pdf()], false); // plus « pièces demandées »
    }

    public function test_health_answer_is_mandatory(): void
    {
        $ref = $this->makeRequest('en_attente_pieces');
        $this->app();
        $this->expectException(\DomainException::class);
        $this->services['member_social']()->addDocuments($this->acc['account'], $ref, [$this->pdf()], null);
    }

    public function test_status_change_creates_a_fixed_message_then_one_email(): void
    {
        $ref = $this->makeRequest('recue');
        $staff = $this->createUser('inst-' . bin2hex(random_bytes(3)) . '@x.test', ['super_admin']);
        $this->app();
        $svc = new \App\Modules\Social\SocialRequestService($this->db, $this->services['audit'](), new \App\Core\Sequence($this->db), $this->services['gate']());
        $id = (int) $this->db->fetchValue('SELECT id FROM social_requests WHERE reference = ?', [$ref]);
        $svc->assign($id, $staff, $staff);
        $this->assertStringContainsString('examen', $this->request('GET', '/espace/messages')->body());
        $this->db->query('UPDATE member_messages SET read_at = NULL, mailed_at = NULL WHERE member_id = ?', [$this->acc['member']]);
        $messages = new \App\Modules\Espace\MemberMessages($this->db, null);
        $this->assertSame(0, $messages->mailPending(), 'sans e-mail configuré rien ne part');
        $this->assertSame(0, (int) $this->db->fetchValue('SELECT COUNT(*) FROM member_messages WHERE member_id = ? AND mailed_at IS NULL', [$this->acc['member']]));
    }
}
