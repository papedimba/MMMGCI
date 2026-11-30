<?php
declare(strict_types=1);

namespace App\Modules\Espace;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Gate;
use App\Core\NotFound;
use App\Modules\Members\MemberScope;
use App\Modules\Members\MemberService;
use DomainException;

/**
 * Demandes de correction de la fiche par l'adhérent : liste blanche de champs, une demande ouverte à la fois, décision d'un gestionnaire.
 * Aucune modification directe de la fiche par l'adhérent. L'audit ne porte que des identifiants et des NOMS de champs (jamais valeurs ni message).
 */
final class CorrectionService
{
    public const FIELDS = ['phone' => 'Téléphone', 'phone_alt' => 'Second téléphone', 'email' => 'Adresse e-mail', 'address' => 'Adresse', 'last_name' => 'Nom',
        'first_names' => 'Prénoms', 'birth_date' => 'Date de naissance', 'birth_place' => 'Lieu de naissance', 'nationality' => 'Nationalité',
        'employment_status' => 'Situation professionnelle', 'employer' => 'Employeur'];

    public function __construct(private Database $db, private Audit $audit, private Gate $gate, private MemberScope $scope, private MemberService $members,
        private MemberMessages $messages)
    {
    }

    /** @return array<string,mixed>|null */
    public function open(int $memberId): ?array
    {
        return $this->db->fetch("SELECT id, fields, created_at FROM member_change_requests WHERE member_id = ? AND status = 'soumise'", [$memberId]);
    }

    /** @param array<string,mixed> $proposed valeurs saisies par champ de FIELDS ; seules celles qui diffèrent comptent. */
    public function submit(int $accountId, array $proposed): int
    {
        return (int) $this->db->atomic(function () use ($accountId, $proposed): int {
            $acc = $this->db->fetch('SELECT member_id FROM member_accounts WHERE id = ?', [$accountId]) ?? throw new NotFound('Compte introuvable.');
            $m = $this->db->fetch('SELECT * FROM members WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [(int) $acc['member_id']]) ?? throw new NotFound('Fiche introuvable.');
            if ($this->open((int) $m['id']) !== null) {
                throw new DomainException('Une demande de correction est déjà en cours d\'examen. Attendez la réponse de la Mutuelle.');
            }
            $fields = [];
            foreach (self::FIELDS as $k => $_) {
                if (!array_key_exists($k, $proposed)) {
                    continue;
                }
                $new = trim((string) $proposed[$k]);
                $old = $m[$k] === null ? '' : (string) $m[$k];
                if ($new !== $old) {
                    $fields[$k] = ['avant' => $m[$k], 'apres' => $new === '' ? null : $new];
                }
            }
            if ($fields === []) {
                throw new DomainException('Aucune information n\'a été modifiée.');
            }
            $this->members->validate($this->merged($m, $fields), false); // mêmes règles que la gestion
            $id = $this->db->insert('member_change_requests', ['member_id' => (int) $m['id'], 'member_account_id' => $accountId,
                'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE)]);
            $this->audit->log(null, 'espace.correction_submitted', 'member_change_request', $id, null, ['fields' => array_keys($fields)]);
            return $id;
        });
    }

    /** @return array<string,mixed> */
    public function find(int $id, int $actor): array
    {
        $r = $this->db->fetch('SELECT * FROM member_change_requests WHERE id = ?', [$id]) ?? throw new NotFound('Demande introuvable.');
        $this->scope->assertMayAccess($actor, (int) $r['member_id']);
        $r['fields'] = json_decode((string) $r['fields'], true);
        return $r;
    }

    public function accept(int $id, int $actor, ?string $message = null): void
    {
        $this->review($id, $actor, 'acceptee', $message);
    }

    public function refuse(int $id, int $actor, string $message): void
    {
        $message = trim($message);
        if ($message === '' || mb_strlen($message) > 500) {
            throw new DomainException('Indiquez un motif de refus de 500 caractères au plus (sans donnée de santé) : il sera montré à l\'adhérent.');
        }
        $this->review($id, $actor, 'refusee', $message);
    }

    private function review(int $id, int $actor, string $outcome, ?string $message): void
    {
        $this->db->atomic(function () use ($id, $actor, $outcome, $message): void {
            if (!$this->gate->allows($actor, 'members.update')) {
                throw new DomainException('Action refusée.');
            }
            $r = $this->db->fetch('SELECT * FROM member_change_requests WHERE id = ? FOR UPDATE', [$id]) ?? throw new NotFound('Demande introuvable.');
            $this->scope->assertMayAccess($actor, (int) $r['member_id']);
            if ($r['status'] !== 'soumise') {
                throw new DomainException('Cette demande a déjà été traitée.');
            }
            $fields = json_decode((string) $r['fields'], true);
            if ($outcome === 'acceptee') {
                $m = $this->db->fetch('SELECT * FROM members WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [(int) $r['member_id']]) ?? throw new NotFound('Fiche introuvable.');
                $this->members->update((int) $m['id'], $this->merged($m, $fields), $actor); // seuls les champs demandés changent
            }
            $this->db->update('member_change_requests', ['status' => $outcome, 'reviewed_by' => $actor, 'reviewed_at' => date('Y-m-d H:i:s'),
                'member_message' => $message === null || $message === '' ? null : $message], ['id' => $id]);
            $this->messages->add((int) $r['member_id'], 'correction_traitee', null, $outcome === 'acceptee' ? 'Acceptée' : 'Refusée', '/espace/fiche');
            $this->audit->log($actor, 'espace.correction_reviewed', 'member_change_request', $id, null, ['outcome' => $outcome, 'fields' => array_keys($fields)]);
        });
    }

    /** Fiche complète courante + valeurs demandées (MemberService::update attend le formulaire complet). @param array<string,mixed> $m @param array<string,array{apres:?string}> $fields @return array<string,mixed> */
    private function merged(array $m, array $fields): array
    {
        $row = array_intersect_key($m, array_flip(['last_name', 'first_names', 'sex', 'birth_date', 'birth_place', 'nationality', 'phone', 'phone_alt', 'email', 'address', 'zone_id',
            'id_document_type', 'id_document_number', 'category_id', 'profession_id', 'specialty_id', 'employment_status', 'employer', 'seaman_book_number', 'seaman_book_expiry',
            'joined_at', 'delegate_id']));
        foreach ($fields as $k => $f) {
            $row[$k] = $f['apres'];
        }
        return $row;
    }
}
