<?php
declare(strict_types=1);

namespace App\Modules\Espace;

use App\Core\Database;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Csrf;
use App\Core\NotFound;
use App\Core\Uploads;
use App\Core\View;
use App\Modules\Contributions\ArrearsService;
use App\Modules\Social\SocialMemberView;
use DomainException;

/** Pages de l'Espace adhérent : tout part du membre de la session ; aucun identifiant de membre n'existe dans une adresse. */
final class EspaceController
{
    public function __construct(private View $view, private Csrf $csrf, private Database $db, private ArrearsService $arrears, private SocialMemberView $social,
        private MemberMessages $messages, private CorrectionService $corrections, private Uploads $uploads, private $session)
    {
    }

    public function home(Request $r): Response
    {
        $mid = $this->mid($r);
        $row = $this->db->fetch('SELECT m.member_number, m.last_name, m.first_names, s.label AS status_label FROM members m JOIN member_statuses s ON s.code = m.status WHERE m.id = ?', [$mid]);
        $last = $this->db->fetch("SELECT p.paid_at, p.amount FROM payments p WHERE p.member_id = ? AND p.cancelled_at IS NULL ORDER BY p.paid_at DESC, p.id DESC LIMIT 1", [$mid]);
        return $this->page($r, 'espace/home', 'Accueil', ['m' => $row, 'situation' => $this->arrears->memberSituation($mid), 'last' => $last,
            'requests' => array_slice($this->social->requestsOf($mid), 0, 3), 'unread' => $this->messages->unread($mid)]);
    }

    public function profile(Request $r): Response
    {
        $mid = $this->mid($r);
        $m = $this->db->fetch('SELECT m.member_number, m.last_name, m.first_names, m.sex, m.birth_date, m.birth_place, m.nationality, m.phone, m.phone_alt, m.email, m.address,
            m.employment_status, m.employer, m.joined_at, m.photo_file_id, z.name AS zone, s.label AS status_label, pr.name AS profession, sp.name AS specialty
            FROM members m JOIN member_statuses s ON s.code = m.status LEFT JOIN zones z ON z.id = m.zone_id LEFT JOIN maritime_professions pr ON pr.id = m.profession_id
            LEFT JOIN maritime_specialties sp ON sp.id = m.specialty_id WHERE m.id = ?', [$mid]);
        $deps = $this->db->fetchAll('SELECT last_name, first_names, relationship, birth_date FROM member_beneficiaries WHERE member_id = ? ORDER BY id', [$mid]);
        return $this->page($r, 'espace/profile', 'Ma fiche', ['m' => $m, 'deps' => $deps, 'open' => $this->corrections->open($mid), 'fields' => CorrectionService::FIELDS]);
    }

    /** Sa propre photo seulement. */
    public function photo(Request $r): Response
    {
        $file = $this->db->fetch('SELECT f.id, f.mime FROM members m JOIN files f ON f.id = m.photo_file_id WHERE m.id = ?', [$this->mid($r)]) ?? throw new NotFound('Photo introuvable.');
        try {
            $body = (string) file_get_contents($this->uploads->path((int) $file['id']));
        } catch (\InvalidArgumentException) {
            throw new NotFound('Photo introuvable.');
        }
        return new Response($body, 200, ['Content-Type' => (string) $file['mime'], 'Content-Length' => (string) strlen($body), 'Content-Disposition' => 'inline; filename="photo"']);
    }

    public function messages(Request $r): Response
    {
        $mid = $this->mid($r);
        $list = $this->messages->list($mid, max(1, (int) $r->input('page', 1)));
        $this->messages->markRead($mid, $list);
        return $this->page($r, 'espace/messages', 'Messages', ['list' => $list]);
    }

    public function correctionForm(Request $r, ?string $error = null, array $values = []): Response
    {
        $mid = $this->mid($r);
        $m = $this->db->fetch('SELECT * FROM members WHERE id = ?', [$mid]) ?? throw new NotFound('Fiche introuvable.');
        return $this->page($r, 'espace/correction', 'Demander une correction', ['fields' => CorrectionService::FIELDS, 'current' => $m, 'values' => $values,
            'error' => $error, 'open' => $this->corrections->open($mid)], $error === null ? 200 : 422);
    }

    public function correctionSubmit(Request $r): Response
    {
        $in = [];
        foreach (array_keys(CorrectionService::FIELDS) as $k) {
            $v = $r->input($k);
            if (is_string($v)) {
                $in[$k] = $v;
            }
        }
        try {
            $this->corrections->submit((int) $r->attribute('member')['account_id'], $in);
        } catch (DomainException $e) {
            return $this->correctionForm($r, $e->getMessage(), $in);
        }
        $this->session->flash('ok', 'Votre demande de correction a été envoyée. La Mutuelle vous répondra dans la rubrique Messages.');
        return Response::redirect('/espace/fiche');
    }

    private function mid(Request $r): int
    {
        return (int) $r->attribute('member')['member_id'];
    }

    /** @param array<string,mixed> $data */
    private function page(Request $r, string $tpl, string $title, array $data, int $status = 200): Response
    {
        return new Response($this->view->render($tpl, ['title' => $title, 'member' => $r->attribute('member'), 'csrfToken' => $this->csrf->token(), 'flash' => $this->session->pullFlash('ok')] + $data, 'layouts/espace'), $status);
    }
}
