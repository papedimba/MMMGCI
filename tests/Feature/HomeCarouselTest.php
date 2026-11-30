<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AdminTestCase;

/** Carrousel de l'accueil : le livret maritime et les images de la Mutuelle, au même niveau. */
final class HomeCarouselTest extends AdminTestCase
{
    private function home(): string
    {
        $this->db->query('UPDATE cms_pages SET parent_id = NULL');
        $this->db->query('DELETE FROM cms_menu_items');
        $this->db->query('DELETE FROM cms_pages');
        $admin = $this->createUser('car-' . bin2hex(random_bytes(3)) . '@x.test', ['resp_communication']);
        $this->actingAs($admin);
        $this->request('POST', '/admin/site/pages/contenu-depart', ['mode' => 'publie']);
        return $this->request('GET', '/')->body();
    }

    public function test_carousel_holds_the_livret_first_then_every_image_with_alt_and_existing_files(): void
    {
        $html = $this->home();
        $this->assertStringContainsString('data-carousel', $html);
        $slides = require dirname(__DIR__, 2) . '/app/views/public/pages/_home_slides.php';
        $this->assertCount(6, $slides);
        $this->assertSame(1 + count($slides), substr_count($html, 'aria-roledescription="diapositive"'));
        $this->assertLessThan((int) strpos($html, 'affiche-embarquement'), (int) strpos($html, 'livret.svg'), 'le livret maritime est la première diapositive');
        foreach ($slides as $s) {
            $this->assertNotSame('', trim($s['alt']), $s['file']);
            foreach ([640, 1100] as $w) {
                $this->assertFileExists(dirname(__DIR__, 2) . "/public/assets/img/home/{$s['file']}-$w.jpg");
            }
            $this->assertStringContainsString('alt="' . htmlspecialchars($s['alt'], ENT_QUOTES, 'UTF-8') . '"', $html, $s['file']);
        }
        $this->assertStringContainsString('carousel.js', $html);
        $this->assertSame(1, substr_count($html, 'carousel.js?v='), 'script chargé une seule fois');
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
