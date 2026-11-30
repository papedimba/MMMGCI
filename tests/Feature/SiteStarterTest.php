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

    public function test_publish_everything_includes_the_template_pages_and_draft_mode_keeps_them_drafts(): void
    {
        $this->emptySite();
        $this->actingAs($this->createUser('com2-' . bin2hex(random_bytes(3)) . '@x.test', ['resp_communication']));
        $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'brouillon']);
        foreach (\App\Modules\Site\ContentSeed::TEMPLATE_PAGES as $slug) {
            $this->assertSame('brouillon', $this->db->fetchValue('SELECT status FROM cms_pages WHERE slug = ?', [$slug]), $slug);
            $this->assertSame(404, $this->request('GET', "/$slug")->status());
            $this->assertStringContainsString('À COMPLÉTER', (string) $this->db->fetchValue('SELECT blocks FROM cms_pages WHERE slug = ?', [$slug]), $slug);
        }
        $this->assertSame(0, $this->published());
        $this->assertSame(302, $this->request('POST', '/admin/site/pages/tout-publier')->status());
        $this->assertSame(0, (int) $this->db->fetchValue("SELECT COUNT(*) FROM cms_pages WHERE status <> 'publie'"), 'toutes les pages sont publiées');
        $this->assertSame(200, $this->request('GET', '/mentions-legales')->status());
        $this->assertSame(200, $this->request('GET', '/confidentialite')->status());
        $this->assertStringContainsString('Mentions légales', $this->request('GET', '/')->body(), 'lien du pied de page actif');
    }

    public function test_publish_all_needs_the_publish_right(): void
    {
        $this->emptySite();
        $this->actingAs($this->createUser('sg2-' . bin2hex(random_bytes(3)) . '@x.test', ['secretaire_general']));
        $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'brouillon']);
        $this->assertSame(403, $this->request('POST', '/admin/site/pages/tout-publier')->status());
        $this->assertSame(0, $this->published());
    }
}
