<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AdminTestCase;

/** Contenu de départ du site depuis l'écran Pages (action humaine explicite) : brouillons, ou création puis publication. */
final class SiteStarterTest extends AdminTestCase
{
    private function emptySite(): void
    {
        $this->db->query('DELETE FROM cms_menu_items');
        $this->db->query('UPDATE cms_pages SET parent_id = NULL');
        $this->db->query('DELETE FROM cms_pages');
    }

    private function published(): int
    {
        return (int) $this->db->fetchValue("SELECT COUNT(*) FROM cms_pages WHERE status = 'publie'");
    }

    public function test_empty_site_offers_the_starter_and_publish_makes_the_site_visible(): void
    {
        $this->emptySite();
        $this->actingAs($this->createUser('com-' . bin2hex(random_bytes(3)) . '@x.test', ['resp_communication']));
        $body = $this->request('GET', '/admin/site/pages')->body();
        $this->assertStringContainsString('Contenu de départ du site', $body);
        $this->assertStringContainsString('pas encore adopté', $body);
        $this->assertSame(302, $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'publie'])->status());
        $this->assertGreaterThanOrEqual(10, $this->published());
        $home = $this->request('GET', '/');
        $this->assertSame(200, $home->status());
        $this->assertStringContainsString('Un nouveau jour se lève', $home->body());
        $this->assertStringNotContainsString('Contenu de départ du site', $this->request('GET', '/admin/site/pages')->body(), 'le panneau disparaît une fois le site créé');
        $before = (int) $this->db->fetchValue('SELECT COUNT(*) FROM cms_pages');
        $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'publie']);
        $this->assertSame($before, (int) $this->db->fetchValue('SELECT COUNT(*) FROM cms_pages'), 'idempotent : aucune page en double ni modifiée');
    }

    public function test_writer_without_publish_right_can_only_create_drafts(): void
    {
        $this->emptySite();
        $this->actingAs($this->createUser('sg-' . bin2hex(random_bytes(3)) . '@x.test', ['secretaire_general']));
        $this->assertSame(403, $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'publie'])->status());
        $this->assertSame(0, (int) $this->db->fetchValue('SELECT COUNT(*) FROM cms_pages'));
        $this->assertSame(302, $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'brouillon'])->status());
        $this->assertGreaterThanOrEqual(10, (int) $this->db->fetchValue('SELECT COUNT(*) FROM cms_pages'));
        $this->assertSame(0, $this->published());
        $this->assertSame(404, $this->request('GET', '/la-mutuelle')->status(), 'un brouillon n\'est jamais visible du public');
    }

    public function test_user_without_page_rights_is_refused(): void
    {
        $this->actingAs($this->createUser('lect-' . bin2hex(random_bytes(3)) . '@x.test', ['lecture_seule']));
        $this->assertSame(403, $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'brouillon'])->status());
    }

    public function test_template_pages_are_drafts_never_published_and_hold_no_invented_text(): void
    {
        $this->emptySite();
        $this->actingAs($this->createUser('com2-' . bin2hex(random_bytes(3)) . '@x.test', ['resp_communication']));
        $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'publie']);
        foreach (\App\Modules\Site\ContentSeed::TEMPLATE_PAGES as $slug) {
            $row = $this->db->fetch('SELECT id, status FROM cms_pages WHERE slug = ?', [$slug]);
            $this->assertNotNull($row, $slug);
            $this->assertSame('brouillon', $row['status'], "$slug ne doit jamais être publié automatiquement");
            $this->assertSame(404, $this->request('GET', "/$slug")->status());
            $blocks = (string) $this->db->fetchValue('SELECT blocks FROM cms_pages WHERE id = ?', [$row['id']]);
            $this->assertStringContainsString('À COMPLÉTER', $blocks, $slug);
        }
        $this->assertGreaterThanOrEqual(10, $this->published());
    }
}
