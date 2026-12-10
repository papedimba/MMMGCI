<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AdminTestCase;

/** Carrousel de l'accueil : diapositives modifiables dans l'administration (livret maritime, affiches et photos de la Mutuelle au départ). */
final class HomeCarouselTest extends AdminTestCase
{
    private int $editor;
    private int $publisher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('DELETE FROM cms_home_slides WHERE asset_path IS NULL'); // l'état des autres tests ne compte pas
        $this->db->query("UPDATE cms_home_slides SET status = 'publie' WHERE asset_path IS NOT NULL");
        $this->editor = $this->createUser('red-' . bin2hex(random_bytes(3)) . '@x.test', ['secretaire_general']);
        $this->publisher = $this->createUser('pub-' . bin2hex(random_bytes(3)) . '@x.test', ['resp_communication']);
    }

    private function home(): string
    {
        $this->db->query('UPDATE cms_pages SET parent_id = NULL');
        $this->db->query('DELETE FROM cms_menu_items');
        $this->db->query('DELETE FROM cms_pages');
        $this->actingAs($this->publisher);
        $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'publie']);
        return $this->request('GET', '/')->body();
    }

    private function media(string $alt = 'Navires à quai'): int
    {
        $file = $this->db->insert('files', ['disk' => 'public', 'path' => '2026/11/' . bin2hex(random_bytes(4)) . '.jpg', 'original_name' => 'x', 'mime' => 'image/jpeg', 'size' => 1, 'sha256' => str_repeat('0', 64)]);
        return $this->db->insert('cms_media', ['file_id' => $file, 'title' => 'Port', 'alt' => $alt]);
    }

    public function test_default_carousel_holds_the_equipe_photo_then_the_livret_then_the_mutuelle_images_with_alt_and_files(): void
    {
        $html = $this->home();
        $this->assertStringContainsString('data-carousel', $html);
        $this->assertSame(8, substr_count($html, 'aria-roledescription="diapositive"'));
        $this->assertLessThan((int) strpos($html, 'livret.svg'), (int) strpos($html, 'equipe-1100'), 'la photo d\'équipe ouvre le carrousel');
        $this->assertLessThan((int) strpos($html, 'affiche-embarquement'), (int) strpos($html, 'livret.svg'), 'le livret maritime précède les affiches');
        $rows = $this->db->fetchAll("SELECT title, alt, asset_path FROM cms_home_slides WHERE status = 'publie' ORDER BY sort_order, id");
        $this->assertCount(8, $rows);
        foreach ($rows as $r) {
            $this->assertNotSame('', trim((string) $r['alt']), $r['title']);
            $this->assertFileExists(dirname(__DIR__, 2) . '/public' . $r['asset_path']);
            $this->assertStringContainsString('alt="' . htmlspecialchars((string) $r['alt'], ENT_QUOTES, 'UTF-8') . '"', $html, $r['title']);
        }
        $this->assertSame(1, substr_count($html, 'carousel.js?v='), 'script chargé une seule fois');
    }

    public function test_editor_adds_a_slide_as_draft_and_only_a_publisher_shows_it(): void
    {
        $m = $this->media();
        $this->actingAs($this->editor);
        $res = $this->request('POST', '/admin/site/carrousel/nouveau', ['title' => 'Journée portes ouvertes', 'body' => 'Rendez-vous annuel des adhérents.', 'alt' => '', 'media_id' => (string) $m,
            'fit' => 'cover', 'sort_order' => '5', 'link_url' => '/adhesion', '_form_complete' => '1']);
        $this->assertSame(302, $res->status());
        $row = $this->db->fetch("SELECT * FROM cms_home_slides WHERE title = 'Journée portes ouvertes'");
        $this->assertSame('brouillon', $row['status']);
        $this->assertSame('Navires à quai', $row['alt'], 'description reprise de la médiathèque');
        $this->request('POST', '/admin/site/carrousel/' . $row['id'] . '/etat', ['to' => 'publie', 'version' => (string) $row['content_version']]);
        $this->assertSame('brouillon', $this->db->fetchValue('SELECT status FROM cms_home_slides WHERE id = ?', [$row['id']]), 'un rédacteur ne publie pas');
        $this->assertStringNotContainsString('Journée portes ouvertes', $this->home());
        $this->actingAs($this->publisher);
        $this->request('POST', '/admin/site/carrousel/' . $row['id'] . '/etat', ['to' => 'publie', 'version' => (string) $row['content_version']]);
        $this->assertSame('publie', $this->db->fetchValue('SELECT status FROM cms_home_slides WHERE id = ?', [$row['id']]));
        $html = $this->request('GET', '/')->body();
        $this->assertStringContainsString('Journée portes ouvertes', $html);
        $this->assertStringContainsString('Rendez-vous annuel des adhérents.', $html);
        $this->assertStringContainsString('<a href="/adhesion">Journée portes ouvertes</a>', $html);
        $this->assertLessThan((int) strpos($html, 'livret.svg'), (int) strpos($html, 'Journée portes ouvertes'), 'ordre : 5 avant 10');
    }

    public function test_validation_alt_image_link_and_order(): void
    {
        $this->actingAs($this->editor);
        $ok = ['title' => 'T', 'alt' => 'Une image', 'fit' => 'cover', 'sort_order' => '1', '_form_complete' => '1'];
        $m = $this->media('');
        foreach ([
            ['media_id' => '', 'message' => 'Choisissez l'],                                 // image obligatoire à la création
            ['media_id' => (string) $m, 'alt' => '', 'message' => 'description'],           // ni alt saisi ni alt du média
            ['media_id' => (string) $this->media(), 'link_url' => 'javascript:alert(1)', 'message' => 'Lien non accepté'],
            ['media_id' => (string) $this->media(), 'sort_order' => '-3', 'message' => 'Ordre'],
            ['media_id' => (string) $this->media(), 'fit' => 'etire', 'message' => 'cadrage'],
            ['media_id' => (string) $this->media(), 'title' => '', 'message' => 'légende'],
        ] as $case) {
            $msg = $case['message'];
            unset($case['message']);
            $before = (int) $this->db->fetchValue('SELECT COUNT(*) FROM cms_home_slides');
            $res = $this->request('POST', '/admin/site/carrousel/nouveau', $case + $ok);
            $this->assertSame(422, $res->status(), $msg);
            $this->assertStringContainsStringIgnoringCase($msg, $res->body());
            $this->assertSame($before, (int) $this->db->fetchValue('SELECT COUNT(*) FROM cms_home_slides'));
        }
    }

    public function test_hostile_text_is_escaped_and_media_in_use_cannot_be_deleted(): void
    {
        $m = $this->media();
        $this->actingAs($this->publisher);
        $this->request('POST', '/admin/site/carrousel/nouveau', ['title' => '<script>alert(1)</script>', 'body' => '"><img src=x>', 'alt' => 'Image', 'media_id' => (string) $m, 'fit' => 'cover', 'sort_order' => '1', '_form_complete' => '1']);
        $row = $this->db->fetch("SELECT id, content_version FROM cms_home_slides WHERE media_id = ?", [$m]);
        $this->request('POST', '/admin/site/carrousel/' . $row['id'] . '/etat', ['to' => 'publie', 'version' => (string) $row['content_version']]);
        $this->home();
        $this->actingAs($this->publisher);
        $html = $this->request('GET', '/')->body();
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<img src=x>', $html);
        $this->app();
        $media = new \App\Modules\Cms\MediaService($this->db, $this->services['audit'](), $this->services['uploads']());
        $this->assertContains('diapositive', array_column($media->usages($m), 'type'));
    }

    public function test_at_most_twelve_published_and_archived_slides_disappear(): void
    {
        $this->actingAs($this->publisher);
        $this->assertSame(8, (int) $this->db->fetchValue("SELECT COUNT(*) FROM cms_home_slides WHERE status = 'publie'"));
        $ids = [];
        for ($i = 0; $i < 6; $i++) {
            $this->request('POST', '/admin/site/carrousel/nouveau', ['title' => "Extra $i", 'alt' => 'x', 'media_id' => (string) $this->media(), 'fit' => 'cover', 'sort_order' => '99', '_form_complete' => '1']);
            $ids[] = (int) $this->db->fetchValue('SELECT id FROM cms_home_slides WHERE title = ?', ["Extra $i"]);
        }
        $ok = 0;
        foreach ($ids as $id) {
            $this->request('POST', "/admin/site/carrousel/$id/etat", ['to' => 'publie', 'version' => '0']);
            $ok += (int) ($this->db->fetchValue('SELECT status FROM cms_home_slides WHERE id = ?', [$id]) === 'publie');
        }
        $this->assertSame(4, $ok, '12 diapositives publiées au plus');
        $first = (int) $this->db->fetchValue("SELECT id FROM cms_home_slides WHERE asset_path LIKE '%livret%'");
        $this->request('POST', "/admin/site/carrousel/$first/etat", ['to' => 'archive']);
        $this->assertStringNotContainsString('livret.svg', $this->request('GET', '/')->body());
    }

    public function test_carousel_script_is_small_and_free_of_dangerous_apis(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/carousel.js');
        $this->assertLessThanOrEqual(4096, strlen($js));
        foreach (['innerHTML', 'outerHTML', 'insertAdjacentHTML', 'eval(', 'fetch(', 'XMLHttpRequest', 'localStorage', 'sessionStorage', 'cookie'] as $bad) {
            $this->assertStringNotContainsString($bad, $js, $bad);
        }
        $this->assertStringContainsString('prefers-reduced-motion', $js, 'pas de défilement automatique si moins d\'animations');
    }

    public function test_images_carry_no_exif_location(): void
    {
        foreach (glob(dirname(__DIR__, 2) . '/public/assets/img/home/*.jpg') ?: [] as $f) {
            $this->assertStringNotContainsString('Exif', (string) file_get_contents($f, false, null, 0, 4096), basename($f) . ' : métadonnées (dont la position GPS) retirées');
        }
    }
}
