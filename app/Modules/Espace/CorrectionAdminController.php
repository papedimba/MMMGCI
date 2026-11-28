<?php
declare(strict_types=1);

namespace App\Modules\Espace;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Gate;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Members\MemberScope;
use DomainException;

/** Demandes de correction à traiter par la gestion (members.update + périmètre). */
final class CorrectionAdminController
{
    public function __construct(private View $view, private Csrf $csrf, private Session $session, private Database $db, private MemberScope $scope, private CorrectionService $corrections, private Gate $gate)
    {
    }

    public function index(Request $r): Response
    {
        [$sql, $params] = $this->scope->where((int) $r->attribute('user')['id'], 'm');
        $rows = $this->db->fetchAll("SELECT c.id, c.created_at, m.member_number, m.last_name, m.first_names FROM member_change_requests c JOIN members m ON m.id = c.member_id
            WHERE c.status = 'soumise' AND m.deleted_at IS NULL AND $sql ORDER BY c.created_at, c.id LIMIT 200", $params);
        return new Response($this->view->render('admin/espace/corrections', ['title' => 'Demandes de correction', 'user' => $r->attribute('user'), 'can' => $this->can($r), 'rows' => $rows, 'flash' => $this->session->pullFlash('status'), 'csrfToken' => $this->csrf->token()], 'layouts/admin'));
    }

    public function show(Request $r, ?string $error = null): Response
    {
        $c = $this->corrections->find((int) $r->attribute('id'), (int) $r->attribute('user')['id']);
        $m = $this->db->fetch('SELECT * FROM members WHERE id = ?', [(int) $c['member_id']]);
        return new Response($this->view->render('admin/espace/correction', ['title' => 'Demande de correction', 'c' => $c, 'm' => $m, 'user' => $r->attribute('user'), 'can' => $this->can($r), 'labels' => CorrectionService::FIELDS,
            'error' => $error, 'csrfToken' => $this->csrf->token()], 'layouts/admin'), $error === null ? 200 : 422);
    }

    public function accept(Request $r): Response
    {
        return $this->act($r, fn (int $id, int $u) => $this->corrections->accept($id, $u), 'Correction appliquée à la fiche.');
    }

    public function refuse(Request $r): Response
    {
        return $this->act($r, fn (int $id, int $u) => $this->corrections->refuse($id, $u, (string) $r->input('message')), 'Demande refusée ; l\'adhérent en est informé.');
    }

    private function can(Request $r): \Closure
    {
        $id = (int) $r->attribute('user')['id'];
        return fn (string $p): bool => $this->gate->allows($id, $p);
    }

    private function act(Request $r, callable $do, string $ok): Response
    {
        try {
            $do((int) $r->attribute('id'), (int) $r->attribute('user')['id']);
        } catch (DomainException $e) {
            return $this->show($r, $e->getMessage());
        }
        $this->session->flash('status', $ok);
        return Response::redirect('/admin/espace/corrections');
    }
}
