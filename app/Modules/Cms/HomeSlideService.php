<?php
declare(strict_types=1);

namespace App\Modules\Cms;

/**
 * Diapositives du carrousel de l'accueil : image (médiathèque ou fichier livré avec le site), légende, texte, lien, cadrage, ordre.
 * Circuit simple (brouillon / publié / archivé) : cms.pages.manage rédige, seul cms.publish publie. Douze diapositives publiées au plus.
 */
final class HomeSlideService extends SimpleContent
{
    protected const TABLE = 'cms_home_slides';
    protected const NOUN = 'home_slide';
    protected const THE = 'Cette diapositive';
    public const MAX_PUBLISHED = 12;
    public const MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    public const FITS = ['cover' => 'Photo : remplit le cadre (bords éventuellement rognés)', 'contain' => 'Affiche : affichée en entier, sans rognage'];

    /** @param array<string,mixed> $data */
    public function create(array $data, int $actor): int
    {
        return $this->db->atomic(function () use ($data, $actor): int {
            $row = $this->clean($data, null);
            $id = $this->db->insert(static::TABLE, $row + ['status' => 'brouillon', 'created_by' => $actor]);
            $this->audit->log($actor, 'cms.home_slide_created', static::TABLE, $id, null, ['status' => 'brouillon']);
            return $id;
        });
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data, int $actor): void
    {
        $this->db->atomic(function () use ($id, $data, $actor): void {
            $old = $this->lock($id);
            $this->assertMayEdit($old, $actor);
            $this->db->update(static::TABLE, $this->clean($data, $old), ['id' => $id]);
            $this->bump($id);
            $this->audit->log($actor, 'cms.home_slide_updated', static::TABLE, $id, ['status' => $old['status']], ['status' => $old['status']]);
        });
    }

    protected function beforePublish(array $row): void
    {
        $n = (int) $this->db->fetchValue("SELECT COUNT(*) FROM cms_home_slides WHERE status = 'publie' AND id <> ?", [(int) $row['id']]);
        if ($n >= self::MAX_PUBLISHED) {
            throw new ContentTransitionInvalid(self::MAX_PUBLISHED . ' diapositives sont déjà publiées : archivez-en une avant d\'en publier une autre.');
        }
    }

    /** @param array<string,mixed> $data @param array<string,mixed>|null $old @return array<string,mixed> */
    private function clean(array $data, ?array $old): array
    {
        $errors = [];
        $title = self::limited($data, 'title', 120, 'La légende', $errors, true);
        $body = self::limited($data, 'body', 300, 'Le texte', $errors);
        $alt = self::limited($data, 'alt', 255, 'La description de l\'image', $errors);
        $link = self::limited($data, 'link_url', 255, 'Le lien', $errors);
        if ($link !== '' && !isset($errors['link_url']) && !Blocks::isSafeUrl($link)) {
            $errors['link_url'] = 'Lien non accepté : adresse https://…, adresse du site (/page), mailto: ou tel:.';
        }
        $fit = self::str($data, 'fit');
        if (!isset(self::FITS[$fit])) {
            $errors['fit'] = 'Choisissez le cadrage : photo ou affiche.';
        }
        $order = self::str($data, 'sort_order');
        if ($order === '' ) {
            $order = '0';
        }
        if (!ctype_digit($order) || (int) $order > 9999) {
            $errors['sort_order'] = 'Ordre : un nombre entier de 0 à 9999 (les plus petits d\'abord).';
        }
        $mediaId = $this->mediaFile($data['media_id'] ?? null, 'media_id', self::MIMES, false, $errors);
        $mid = $mediaId === null ? null : (int) $data['media_id']; // existence et type vérifiés par mediaFile()
        $asset = $old['asset_path'] ?? null;
        if ($mid === null && !isset($errors['media_id'])) {
            if ($asset === null && ($old === null || $old['media_id'] === null)) {
                $errors['media_id'] = 'Choisissez l\'image dans la médiathèque (Site web › Médias : JPG, PNG ou WebP).';
            }
            $mid = $old === null ? null : ($old['media_id'] === null ? null : (int) $old['media_id']);
        } elseif ($mid !== null) {
            $asset = null; // l'image choisie remplace celle livrée avec le site
        }
        if ($errors === []) {
            $finalAlt = $alt !== '' ? $alt : ($old !== null && $mid === ($old['media_id'] === null ? null : (int) $old['media_id']) ? (string) $old['alt'] : '');
            if ($finalAlt === '' && $mid !== null) {
                $finalAlt = (string) $this->db->fetchValue('SELECT alt FROM cms_media WHERE id = ?', [$mid]);
            }
            if (trim($finalAlt) === '') {
                $errors['alt'] = 'La description de l\'image est obligatoire : elle décrit l\'image aux personnes qui ne la voient pas.';
            }
            $alt = $finalAlt;
        }
        if ($errors !== []) {
            throw new PageInvalid($errors);
        }
        return ['title' => $title, 'body' => $body ?: null, 'link_url' => $link ?: null, 'alt' => $alt, 'media_id' => $mid, 'asset_path' => $asset, 'fit' => $fit, 'sort_order' => (int) $order];
    }
}
