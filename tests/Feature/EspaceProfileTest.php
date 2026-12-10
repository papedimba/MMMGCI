<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AdminTestCase;
use Tests\Support\EspaceFixtures;

/** Accueil, fiche, demandes de correction et messages de l'Espace adhérent (L15 tâche 5). */
final class EspaceProfileTest extends AdminTestCase
{
    use EspaceFixtures;

    private array $acc;
    private int $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('DELETE FROM login_attempts');
        $this->db->query("UPDATE settings SET status = 'non_configure', validated_by = NULL, validated_at = NULL, decision_ref = NULL WHERE `group` = 'espace'");
        $this->db->query("UPDATE settings SET `value` = ? WHERE `group` = 'espace' AND `key` = 'status_access'", ['{"actif":"complet","suspendu":"lecture","radie":"desactive","decede":"desactive"}']);
        $this->acc = $this->memberWithAccount(['id_document_number' => 'SECRET-ID-777', 'seaman_book_number' => 'LIVRET-555', 'phone' => '0701020304', 'birth_date' => '1980-05-17',
            'sex' => 'M', 'status' => 'actif']);
        $this->staff = $this->createUser('corr-' . bin2hex(random_bytes(3)) . '@x.test', ['gest_adherents']);
    }

    private function login(): void
    {
        $this->espaceLogin($this->memberNumber($this->acc['member']));
    }

    private function open(): int
    {
        return (int) $this->db->fetchValue("SELECT id FROM member_change_requests WHERE member_id = ? AND status = 'soumise'", [$this->acc['member']]);
    }

    public function test_profile_shows_only_session_member_and_never_id_numbers(): void
    {
        $other = $this->memberWithAccount(['last_name' => 'AutreMarin', 'phone' => '0799999999']);
        $this->login();
        $body = $this->request('GET', '/espace/fiche')->body();
        $this->assertStringContainsString('0701020304', $body);
        foreach (['SECRET-ID-777', 'LIVRET-555', 'AutreMarin', '0799999999'] as $leak) {
            $this->assertStringNotContainsString($leak, $body);
        }
        $this->assertSame(404, $this->request('GET', '/espace/photo')->status());
        $this->assertSame(200, $this->request('GET', '/espace')->status());
        $this->assertNotNull($other);
    }

    public function test_home_never_says_up_to_date_without_validated_rule(): void
    {
        $this->login();
        $this->assertStringNotContainsString('à jour', $this->request('GET', '/espace')->body());
    }

    public function test_correction_only_whitelisted_fields_and_one_open(): void
    {
        $this->login();
        $res = $this->espacePost('/espace/fiche/correction', ['phone' => '0711111111', 'id_document_number' => 'FORGE-1', 'status' => 'radie']);
        $this->assertSame(302, $res->status());
        $fields = json_decode((string) $this->db->fetchValue('SELECT fields FROM member_change_requests WHERE member_id = ?', [$this->acc['member']]), true);
        $this->assertSame(['phone'], array_keys($fields));
        $this->assertSame('0701020304', $this->db->fetchValue('SELECT phone FROM members WHERE id = ?', [$this->acc['member']]), 'la fiche ne change pas avant validation');
        $this->assertSame(422, $this->espacePost('/espace/fiche/correction', ['phone' => '0722222222'])->status(), 'une seule demande ouverte');
        $audit = (string) $this->db->fetchValue("SELECT new_values FROM audit_logs WHERE action = 'espace.correction_submitted' ORDER BY id DESC LIMIT 1");
        $this->assertStringNotContainsString('0711111111', $audit);
    }

    public function test_correction_must_change_something_and_read_only_cannot_submit(): void
    {
        $this->login();
        $this->assertSame(422, $this->espacePost('/espace/fiche/correction', ['phone' => '0701020304'])->status());
        $this->db->query("UPDATE members SET status = 'suspendu' WHERE id = ?", [$this->acc['member']]);
        $this->assertSame(403, $this->espacePost('/espace/fiche/correction', ['phone' => '0733333333'])->status());
        $this->assertSame(200, $this->request('GET', '/espace/fiche')->status(), 'la consultation reste possible');
    }

    public function test_accept_applies_only_requested_fields_and_notifies(): void
    {
        $this->login();
        $this->espacePost('/espace/fiche/correction', ['phone' => '0744444444']);
        $id = $this->open();
        $this->actingAs($this->staff);
        $this->assertSame(302, $this->request('POST', "/admin/espace/corrections/$id/accepter")->status());
        $m = $this->db->fetch('SELECT phone, last_name, id_document_number FROM members WHERE id = ?', [$this->acc['member']]);
        $this->assertSame(['0744444444', 'Marin', 'SECRET-ID-777'], array_values($m));
        $audit = (string) $this->db->fetchValue("SELECT new_values FROM audit_logs WHERE action = 'espace.correction_reviewed' ORDER BY id DESC LIMIT 1");
        $this->assertStringNotContainsString('0744444444', $audit);
        $this->assertSame(1, (int) $this->db->fetchValue('SELECT COUNT(*) FROM member_messages WHERE member_id = ? AND read_at IS NULL', [$this->acc['member']]));
        $this->login();
        $this->assertStringContainsString('Acceptée', $this->request('GET', '/espace/messages')->body());
        $this->assertSame(0, (int) $this->db->fetchValue('SELECT COUNT(*) FROM member_messages WHERE member_id = ? AND read_at IS NULL', [$this->acc['member']]));
    }

    public function test_refusal_needs_a_message_and_staff_need_members_update(): void
    {
        $this->login();
        $this->espacePost('/espace/fiche/correction', ['phone' => '0755555555']);
        $id = $this->open();
        $this->actingAs($this->createUser('lect-' . bin2hex(random_bytes(3)) . '@x.test', ['lecture_seule']));
        $this->assertSame(403, $this->request('POST', "/admin/espace/corrections/$id/refuser", ['message' => 'non'])->status());
        $this->actingAs($this->staff);
        $this->assertSame(422, $this->request('POST', "/admin/espace/corrections/$id/refuser", ['message' => ''])->status());
        $this->assertSame(302, $this->request('POST', "/admin/espace/corrections/$id/refuser", ['message' => 'Justificatif manquant.'])->status());
        $this->assertSame('0701020304', $this->db->fetchValue('SELECT phone FROM members WHERE id = ?', [$this->acc['member']]));
    }

    public function test_hostile_values_are_escaped(): void
    {
        $this->login();
        $this->espacePost('/espace/fiche/correction', ['address' => '<script>alert(1)</script>']);
        $id = $this->open();
        $this->actingAs($this->staff);
        $body = $this->request('GET', "/admin/espace/corrections/$id")->body();
        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('&lt;script&gt;', $body);
    }
}
