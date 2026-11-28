<?php
declare(strict_types=1);

namespace App\Modules\System;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Gate;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Migrator;
use App\Core\NotFound;
use App\Core\Session;
use App\Core\View;
use Throwable;

/** Sauvegardes, mises à jour (migrations) et mode maintenance, sans SSH : super administrateur technique (system.manage). */
final class SystemController
{
    public function __construct(private View $view, private Csrf $csrf, private Session $session, private Database $db, private Gate $gate, private Audit $audit,
        private BackupService $backups, private Migrator $migrator, private string $maintenanceFlag, private bool $passphraseSet)
    {
    }

    public function index(Request $r): Response
    {
        $user = $r->attribute('user');
        return new Response($this->view->render('admin/system/index', ['title' => 'Système', 'user' => $user, 'can' => fn (string $p): bool => $this->gate->allows((int) $user['id'], $p),
            'csrfToken' => $this->csrf->token(), 'flash' => $this->session->pullFlash('status'), 'flashKind' => $this->session->pullFlash('kind') ?? 'ok',
            'backups' => $this->backups->list(), 'pending' => $this->migrator->pending(), 'maintenance' => is_file($this->maintenanceFlag),
            'passphraseSet' => $this->passphraseSet], 'layouts/admin'));
    }

    public function backup(Request $r): Response
    {
        try {
            $names = $this->backups->run();
            $this->audit->log((int) $r->attribute('user')['id'], 'system.backup_run', 'system', null, null, ['files' => $names]);
            return $this->back('Sauvegarde créée : ' . implode(', ', $names) . '.');
        } catch (Throwable $e) {
            return $this->back($e instanceof \RuntimeException ? $e->getMessage() : 'La sauvegarde a échoué : voir le journal des erreurs.', 'danger');
        }
    }

    /** Téléchargement d'un fichier CHIFFRÉ ; le nom doit être exactement celui d'une sauvegarde (jamais un chemin). */
    public function download(Request $r): Response
    {
        $path = $this->backups->path((string) $r->attribute('name')) ?? throw new NotFound('Sauvegarde introuvable.');
        $this->audit->log((int) $r->attribute('user')['id'], 'system.backup_downloaded', 'system', null, null, ['file' => basename($path)]);
        return new Response((string) file_get_contents($path), 200, ['Content-Type' => 'application/octet-stream', 'Content-Length' => (string) filesize($path),
            'Content-Disposition' => 'attachment; filename="' . basename($path) . '"', 'Cache-Control' => 'no-store']);
    }

    public function maintenance(Request $r): Response
    {
        $on = $r->input('etat') === 'on';
        if ($on) {
            file_put_contents($this->maintenanceFlag, gmdate('c'));
        } else {
            @unlink($this->maintenanceFlag);
        }
        $this->audit->log((int) $r->attribute('user')['id'], 'system.maintenance', 'system', null, null, ['on' => $on]);
        return $this->back($on ? 'Mode maintenance activé : le site public et l\'Espace adhérent affichent une page d\'attente ; l\'administration reste accessible.' : 'Mode maintenance désactivé.');
    }

    /** Applique les migrations en attente. Faire une sauvegarde avant : une migration ne s'annule pas. */
    public function migrate(Request $r): Response
    {
        try {
            $done = $this->migrator->migrate();
            $this->audit->log((int) $r->attribute('user')['id'], 'system.migrated', 'system', null, null, ['migrations' => $done]);
            return $this->back($done === [] ? 'Aucune migration en attente.' : count($done) . ' migration(s) appliquée(s).');
        } catch (Throwable $e) {
            error_log('Migration en échec : ' . get_class($e));
            return $this->back('Une migration a échoué : la base peut être partiellement modifiée. Restaurez la dernière sauvegarde ou contactez le développeur.', 'danger');
        }
    }

    private function back(string $msg, string $kind = 'ok'): Response
    {
        $this->session->flash('status', $msg);
        $this->session->flash('kind', $kind);
        return Response::redirect('/admin/systeme');
    }
}
