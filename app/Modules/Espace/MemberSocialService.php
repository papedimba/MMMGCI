<?php
declare(strict_types=1);

namespace App\Modules\Espace;

use App\Core\Audit;
use App\Core\Database;
use App\Core\NotFound;
use App\Core\Sequence;
use App\Core\Settings;
use App\Core\Uploads;
use App\Modules\Finance\Ledger;
use App\Modules\Social\SocialRequestService;
use DomainException;
use Throwable;

/**
 * Ce que l'adhérent écrit lui-même sur ses demandes d'assistance : envoyer les pièces demandées, et (si les instances l'ont validé, C38) déposer une demande.
 * Jamais de droit à une aide : une demande déposée arrive « reçue » et suit le circuit normal. L'audit ne porte que des identifiants et des indicateurs.
 */
final class MemberSocialService
{
    public const MAX_FILES = 5;
    public const MAX_DOCS_PER_REQUEST = 20;
    public const MAX_OPEN_ONLINE = 3;

    public function __construct(private Database $db, private Audit $audit, private Sequence $sequence, private Uploads $uploads, private Settings $settings)
    {
    }

    public function onlineFilingOpen(): bool
    {
        try {
            return $this->settings->isValidated('espace', 'depot_demande_en_ligne') && $this->settings->get('espace', 'depot_demande_en_ligne') === true;
        } catch (Throwable) {
            return false;
        }
    }

    /** @return list<array{id:int,name:string}> types actifs proposés pour un dépôt en ligne (aucun critère ni montant montré). */
    public function types(): array
    {
        return array_map(static fn (array $t): array => ['id' => (int) $t['id'], 'name' => $t['name']], $this->db->fetchAll('SELECT id, name FROM social_request_types WHERE is_active = 1 ORDER BY name'));
    }

    /**
     * Pièces demandées par l'instruction : seulement sur SA demande, tant qu'elle est « pièces demandées » ; la demande repasse en instruction.
     * @param list<array<string,mixed>> $files entrées de $_FILES déjà éclatées @return int nombre de pièces
     */
    public function addDocuments(int $accountId, string $reference, array $files, ?bool $medical): int
    {
        if ($medical === null) {
            throw new DomainException('Indiquez si les pièces contiennent des informations de santé (oui ou non).');
        }
        $files = array_values(array_filter($files, static fn (array $f): bool => (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE));
        if ($files === [] || count($files) > self::MAX_FILES) {
            throw new DomainException('Joignez entre 1 et ' . self::MAX_FILES . ' fichiers (PDF, JPG ou PNG).');
        }
        $paths = [];
        try {
            return (int) $this->db->atomic(function () use ($accountId, $reference, $files, $medical, &$paths): int {
                $acc = $this->db->fetch('SELECT member_id FROM member_accounts WHERE id = ?', [$accountId]) ?? throw new NotFound('Compte introuvable.');
                $r = $this->db->fetch('SELECT id, status, reference FROM social_requests WHERE reference = ? AND member_id = ? FOR UPDATE', [$reference, (int) $acc['member_id']])
                    ?? throw new NotFound('Demande introuvable.');
                if ($r['status'] !== 'en_attente_pieces') {
                    throw new DomainException('Cette demande n\'attend pas de pièces pour le moment.');
                }
                if ((int) $this->db->fetchValue('SELECT COUNT(*) FROM social_request_documents WHERE social_request_id = ?', [(int) $r['id']]) + count($files) > self::MAX_DOCS_PER_REQUEST) {
                    throw new DomainException('Trop de pièces sur cette demande : contactez la Mutuelle.');
                }
                foreach ($files as $f) {
                    $fileId = $this->uploads->store($f, 'document', false, null);
                    $paths[] = $this->uploads->path($fileId);
                    $this->db->insert('social_request_documents', ['social_request_id' => (int) $r['id'], 'file_id' => $fileId, 'kind' => 'piece',
                        'label' => 'Pièce envoyée par l\'adhérent', 'is_medical' => $medical ? 1 : 0, 'uploaded_by_account_id' => $accountId]);
                }
                if ($medical) {
                    $this->db->update('social_requests', ['contains_medical_data' => 1], ['id' => (int) $r['id']]);
                }
                $this->db->update('social_requests', ['status' => 'en_instruction'], ['id' => (int) $r['id']]);
                $this->db->insert('social_request_events', ['social_request_id' => (int) $r['id'], 'from_status' => 'en_attente_pieces', 'to_status' => 'en_instruction',
                    'action' => 'memberDocuments', 'user_id' => null, 'member_account_id' => $accountId]);
                $this->audit->log(null, 'social.member_documents_added', 'social_request', (int) $r['id'], ['status' => 'en_attente_pieces'],
                    ['status' => 'en_instruction', 'count' => count($files), 'is_medical' => $medical], $r['reference']);
                return count($files);
            });
        } catch (Throwable $e) {
            foreach ($paths as $p) {
                if (is_file($p)) {
                    @unlink($p);
                }
            }
            throw $e;
        }
    }

    /** Dépôt en ligne (C38) : fermé tant que le réglage n'est pas validé. @param array<string,mixed> $in type_id, description, beneficiary_id? @return string référence */
    public function submit(int $accountId, array $in): string
    {
        if (!$this->onlineFilingOpen()) {
            throw new DomainException('Le dépôt de demande en ligne n\'est pas ouvert. Adressez-vous à la Mutuelle.');
        }
        $typeId = (int) ($in['type_id'] ?? 0);
        $desc = SocialRequestService::text(is_string($in['description'] ?? null) ? $in['description'] : null, 5000, 'Description')
            ?? throw new DomainException('Décrivez votre demande (5 000 caractères au plus, sans donnée de santé détaillée).');
        $bid = ($in['beneficiary_id'] ?? '') === '' ? null : (int) $in['beneficiary_id'];
        return (string) $this->db->atomic(function () use ($accountId, $typeId, $desc, $bid): string {
            $acc = $this->db->fetch('SELECT member_id FROM member_accounts WHERE id = ?', [$accountId]) ?? throw new NotFound('Compte introuvable.');
            $mid = (int) $acc['member_id'];
            $this->db->fetch('SELECT id FROM members WHERE id = ? FOR UPDATE', [$mid]); // sérialise les dépôts d'un même adhérent
            if ((int) $this->db->fetchValue('SELECT is_active FROM social_request_types WHERE id = ?', [$typeId]) !== 1) {
                throw new DomainException('Choisissez un type de demande dans la liste.');
            }
            if ($bid !== null && $this->db->fetchValue('SELECT 1 FROM member_beneficiaries WHERE id = ? AND member_id = ?', [$bid, $mid]) === null) {
                throw new DomainException('Cet ayant droit n\'est pas rattaché à votre fiche.');
            }
            if ((int) $this->db->fetchValue("SELECT COUNT(*) FROM social_requests WHERE member_id = ? AND channel = 'espace_adherent' AND status <> 'cloturee'", [$mid]) >= self::MAX_OPEN_ONLINE) {
                throw new DomainException('Vous avez déjà ' . self::MAX_OPEN_ONLINE . ' demandes en ligne en cours : attendez qu\'elles soient traitées.');
            }
            $reference = $this->sequence->next('social_request', 'AS', 4);
            $id = $this->db->insert('social_requests', ['reference' => $reference, 'member_id' => $mid, 'beneficiary_id' => $bid, 'type_id' => $typeId,
                'received_at' => Ledger::now()->format('Y-m-d'), 'channel' => 'espace_adherent', 'description' => $desc, 'priority' => 'normale', 'status' => 'recue',
                'created_by' => null, 'created_by_account_id' => $accountId]);
            $this->db->insert('social_request_events', ['social_request_id' => $id, 'from_status' => null, 'to_status' => 'recue', 'action' => 'register', 'user_id' => null,
                'member_account_id' => $accountId]);
            $this->audit->log(null, 'social.registered_online', 'social_request', $id, null, ['status' => 'recue', 'type_id' => $typeId, 'beneficiary_id' => $bid], $reference);
            return $reference;
        });
    }
}
