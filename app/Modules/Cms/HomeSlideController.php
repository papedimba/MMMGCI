<?php
declare(strict_types=1);

namespace App\Modules\Cms;

use App\Core\Csrf;
use App\Core\Gate;
use App\Core\Http\Request;
use App\Core\Session;
use App\Core\View;

/** Écrans du carrousel de l'accueil (/admin/site/carrousel). */
final class HomeSlideController extends SimpleScreen
{
    protected const SUBTITLE = 'Images du carrousel de la page d\'accueil, chacune avec sa légende et son texte. Seules les diapositives publiées sont visibles, dans l\'ordre indiqué (douze au plus).';

    public function __construct(View $view, Csrf $csrf, Session $session, Gate $gate, private HomeSlideService $slides)
    {
        parent::__construct($view, $csrf, $session, $gate, $slides);
    }

    protected function base(): string
    {
        return '/admin/site/carrousel';
    }

    protected function names(): array
    {
        return ['home-slides', 'diapositive', 'carrousel d\'accueil'];
    }

    protected function fields(): array
    {
        return ['title', 'body', 'alt', 'link_url', 'media_id', 'fit', 'sort_order'];
    }

    protected function columns(): array
    {
        $base = $this->base();
        return [
            ['sort_order', 'Ordre'],
            ['title', 'Légende', '', false, static fn (array $a): string => '<a href="' . e($base . '/' . $a['id']) . '">' . e($a['title']) . '</a>'],
            ['fit', 'Cadrage', '', false, static fn (array $a): string => e($a['fit'] === 'contain' ? 'Affiche (entière)' : 'Photo')],
        ];
    }

    /** Liste dans l'ordre d'affichage. */
    protected function notice(): string
    {
        return '';
    }

    protected function persist(Request $r, ?array $row, array $values): int
    {
        if ($row === null) {
            return $this->slides->create($values, $this->actor($r));
        }
        $this->slides->update((int) $row['id'], $values, $this->actor($r));
        return (int) $row['id'];
    }

    protected function formData(?array $row): array
    {
        return ['images' => ['' => $row !== null ? '— Garder l\'image actuelle —' : '— Choisir —'] + $this->slides->mediaChoices(HomeSlideService::MIMES), 'fits' => HomeSlideService::FITS,
            'asset' => $row['asset_path'] ?? null];
    }

    protected function prefill(array $row): array
    {
        $row['media_id'] = '';
        $row['sort_order'] = (string) $row['sort_order'];
        return $row;
    }
}
