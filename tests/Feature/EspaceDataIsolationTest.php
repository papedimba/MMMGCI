<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AdminTestCase;
use Tests\Support\EspaceFixtures;

/** Accès croisé : un adhérent ne lit rien d'un autre, sur 100 % des routes GET de /espace (L15 tâches 6, 7 et 9). */
final class EspaceDataIsolationTest extends AdminTestCase
{
    use EspaceFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('DELETE FROM login_attempts');
        $this->db->query("UPDATE settings SET status = 'non_configure', validated_by = NULL, validated_at = NULL, decision_ref = NULL WHERE `group` = 'espace'");
        $this->db->query("UPDATE settings SET `value` = ? WHERE `group` = 'espace' AND `key` = 'status_access'", ['{"actif":"complet","suspendu":"lecture","radie":"desactive","decede":"desactive"}']);
    }

    public function test_member_reads_nothing_of_another_member_on_any_get_route(): void
    {
        $a = $this->memberWithAccount(['last_name' => 'Alpha', 'status' => 'actif']);
        $b = $this->memberWithAccount(['last_name' => 'BetaSecret', 'phone' => '0788888888', 'address' => 'Rue BetaSecret', 'status' => 'actif']);
        $pay = $this->db->insert('payments', ['reference' => 'PAY-B-' . getmypid(), 'member_id' => $b['member'], 'amount' => '7777.00', 'method' => 'especes',
            'paid_at' => '2026-01-10 10:00:00', 'idempotency_key' => 'k-' . getmypid() . bin2hex(random_bytes(3))]);
        $this->db->insert('receipts', ['payment_id' => $pay, 'receipt_number' => 'REC-BETA-1', 'issued_at' => '2026-01-10 10:00:00']);
        $this->db->insert('membership_cards', ['member_id' => $b['member'], 'card_number' => 'CARTE-BETA-9', 'verify_token' => bin2hex(random_bytes(32)), 'issued_at' => '2026-01-10 10:00:00']);
        $this->db->insert('member_messages', ['member_id' => $b['member'], 'kind' => 'correction_traitee', 'label' => 'MsgBeta', 'link' => '/espace/fiche']);
        $this->espaceLogin($this->memberNumber($a['member']));
        $this->assertSame($a['account'], $this->loggedAccount());

        $seen = 0;
        foreach ($this->services['router']->routes() as $r) {
            if ($r['method'] !== 'GET' || !str_starts_with($r['pattern'], '/espace')) {
                continue;
            }
            $path = str_replace('{number:[A-Za-z0-9-]{1,40}}', 'REC-BETA-1', $r['pattern']);
            if (str_contains($path, '{')) {
                continue; // routes publiques à jeton (activation, lien de réinitialisation) : couvertes ailleurs
            }
            $res = $this->request('GET', $path);
            $this->assertNotSame(500, $res->status(), $path);
            foreach (['BetaSecret', '0788888888', '7777', 'CARTE-BETA-9', 'REC-BETA-1', 'MsgBeta'] as $leak) {
                $this->assertStringNotContainsString($leak, $res->body(), "$path fuit « $leak »");
            }
            $seen++;
        }
        $this->assertGreaterThanOrEqual(8, $seen);
        $this->assertSame(404, $this->request('GET', '/espace/recus/REC-BETA-1')->status());
        $this->assertSame(404, $this->request('GET', '/espace/photo')->status());
    }

    public function test_own_receipt_card_and_contributions_are_shown(): void
    {
        $a = $this->memberWithAccount(['last_name' => 'Alpha', 'status' => 'actif']);
        $pay = $this->db->insert('payments', ['reference' => 'PAY-A-' . getmypid(), 'member_id' => $a['member'], 'amount' => '5000.00', 'method' => 'especes',
            'paid_at' => '2026-02-10 10:00:00', 'idempotency_key' => 'ka-' . getmypid() . bin2hex(random_bytes(3))]);
        $this->db->insert('receipts', ['payment_id' => $pay, 'receipt_number' => 'REC-ALPHA-1', 'issued_at' => '2026-02-10 10:00:00']);
        $this->espaceLogin($this->memberNumber($a['member']));
        $this->assertStringContainsString('Aucune carte', $this->request('GET', '/espace/carte')->body());
        $this->db->insert('membership_cards', ['member_id' => $a['member'], 'card_number' => 'CARTE-ALPHA-1', 'verify_token' => bin2hex(random_bytes(32)), 'issued_at' => '2026-02-10 10:00:00']);
        $this->assertStringContainsString('CARTE-ALPHA-1', $this->request('GET', '/espace/carte')->body());
        $this->assertStringContainsString('REC-ALPHA-1', $this->request('GET', '/espace/cotisations')->body());
        $rec = $this->request('GET', '/espace/recus/REC-ALPHA-1');
        $this->assertSame(200, $rec->status());
        $this->assertStringNotContainsString('Reçu par', $rec->body());
        $this->assertSame(200, $this->request('GET', '/espace/demandes')->status());
    }
}
