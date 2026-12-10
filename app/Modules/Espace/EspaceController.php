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
        private MemberMessages $messages, private CorrectionService $corrections, private Uploads $uploads, private $session, private MemberSocialService $memberSocial)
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

    public function contributions(Request $r): Response
    {
        $mid = $this->mid($r);
        $calls = $this->db->fetchAll("SELECT c.period_label, c.amount_due, c.due_date, c.status, t.name AS type FROM contribution_calls c JOIN contribution_types t ON t.id = c.contribution_type_id
            WHERE c.member_id = ? AND c.status <> 'annulee' ORDER BY c.due_date DESC, c.id DESC LIMIT 100", [$mid]);
        $pays = $this->db->fetchAll('SELECT p.paid_at, p.amount, r.receipt_number FROM payments p LEFT JOIN receipts r ON r.payment_id = p.id AND r.cancelled_at IS NULL
            WHERE p.member_id = ? AND p.cancelled_at IS NULL ORDER BY p.paid_at DESC, p.id DESC LIMIT 100', [$mid]);
        return $this->page($r, 'espace/contributions', 'Mes cotisations', ['calls' => $calls, 'pays' => $pays, 'situation' => $this->arrears->memberSituation($mid)]);
    }

    /** Reçu imprimable de SES paiements : même montant que la gestion, sans le nom de l'encaisseur ni le motif d'annulation. */
    public function receipt(Request $r): Response
    {
        $rec = $this->db->fetch('SELECT r.receipt_number, r.issued_at, p.amount, p.paid_at, m.last_name, m.first_names, m.member_number, t.name AS type, c.period_label
            FROM receipts r JOIN payments p ON p.id = r.payment_id JOIN members m ON m.id = p.member_id LEFT JOIN contribution_calls c ON c.id = p.contribution_call_id
            LEFT JOIN contribution_types t ON t.id = c.contribution_type_id WHERE r.receipt_number = ? AND p.member_id = ? AND p.cancelled_at IS NULL AND r.cancelled_at IS NULL',
            [(string) $r->attribute('number'), $this->mid($r)]) ?? throw new NotFound('Reçu introuvable.');
        return $this->page($r, 'espace/receipt', 'Reçu ' . $rec['receipt_number'], ['rec' => $rec]);
    }

    /** « Ma carte » : visible seulement si une carte a été délivrée et n'est pas révoquée. */
    public function card(Request $r): Response
    {
        $mid = $this->mid($r);
        $card = $this->db->fetch('SELECT c.card_number, c.issued_at, c.expires_at, m.last_name, m.first_names, m.member_number FROM membership_cards c JOIN members m ON m.id = c.member_id
            WHERE c.member_id = ? AND c.issued_at IS NOT NULL AND c.revoked_at IS NULL ORDER BY c.id DESC LIMIT 1', [$mid]);
        return $this->page($r, 'espace/card', 'Ma carte', ['card' => $card]);
    }

    public function requests(Request $r): Response
    {
        return $this->page($r, 'espace/requests', 'Mes demandes d\'assistance', ['requests' => $this->social->requestsOf($this->mid($r)),
            'filing' => $this->memberSocial->onlineFilingOpen(), 'error' => $this->session->pullFlash('error')]);
    }

    /** Pièces demandées : jusqu'à 3 fichiers, réponse « santé : oui/non » obligatoire et sans valeur par défaut. */
    public function addDocuments(Request $r): Response
    {
        $files = array_values(array_filter([$r->file('piece1'), $r->file('piece2'), $r->file('piece3')]));
        $m = $r->input('sante');
        try {
            $n = $this->memberSocial->addDocuments((int) $r->attribute('member')['account_id'], (string) $r->attribute('reference'), $files, $m === 'oui' ? true : ($m === 'non' ? false : null));
        } catch (DomainException|\App\Core\UploadError $e) {
            $this->session->flash('error', $e->getMessage());
            return Response::redirect('/espace/demandes');
        }
        $this->session->flash('ok', $n . ' pièce' . ($n > 1 ? 's envoyées' : ' envoyée') . '. Votre demande repasse en cours d\'examen.');
        return Response::redirect('/espace/demandes');
    }

    public function newRequestForm(Request $r, ?string $error = null, array $values = []): Response
    {
        if (!$this->memberSocial->onlineFilingOpen()) {
            return Response::redirect('/espace/demandes');
        }
        $deps = $this->db->fetchAll('SELECT id, last_name, first_names, relationship FROM member_beneficiaries WHERE member_id = ? ORDER BY id', [$this->mid($r)]);
        return $this->page($r, 'espace/new-request', 'Nouvelle demande d\'assistance', ['types' => $this->memberSocial->types(), 'deps' => $deps, 'values' => $values, 'error' => $error], $error === null ? 200 : 422);
    }

    public function newRequest(Request $r): Response
    {
        $in = ['type_id' => $r->input('type_id'), 'description' => $r->input('description'), 'beneficiary_id' => $r->input('beneficiary_id')];
        try {
            $ref = $this->memberSocial->submit((int) $r->attribute('member')['account_id'], $in);
        } catch (DomainException $e) {
            return $this->newRequestForm($r, $e->getMessage(), $in);
        }
        $this->session->flash('ok', "Votre demande $ref a été enregistrée. Elle sera examinée par la Mutuelle : elle ne donne aucun droit automatique à une aide.");
        return Response::redirect('/espace/demandes');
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
