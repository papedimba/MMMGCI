<?php
declare(strict_types=1);

namespace App\Modules\Espace;

use App\Core\Database;
use App\Modules\Auth\LinkMailer;

/**
 * Messages à l'adhérent : texte fixe composé à l'affichage (jamais de texte libre, donc jamais de donnée de santé).
 * add() s'exécute dans la transaction de l'appelant, avant son Audit::log ; l'e-mail part ensuite, sans autre contenu que « un message vous attend ».
 */
final class MemberMessages
{
    private const KINDS = ['demande_avancee' => 'Votre demande %s : %s.', 'correction_traitee' => 'Votre demande de correction : %s%s.'];
    private const PER_PAGE = 20;

    public function __construct(private Database $db, private ?LinkMailer $mail = null, private string $appUrl = '')
    {
    }

    public function add(int $memberId, string $kind, ?string $ref, string $label, string $link): int
    {
        return $this->db->insert('member_messages', ['member_id' => $memberId, 'kind' => $kind, 'subject_ref' => $ref, 'label' => $label, 'link' => $link]);
    }

    /** Différé : relit le message ; rien n'est envoyé s'il n'existe plus (transaction annulée) ou sans adresse e-mail. */
    public function notifyByMail(int $messageId): void
    {
        $m = $this->db->fetch('SELECT mm.id, b.email FROM member_messages mm JOIN members b ON b.id = mm.member_id WHERE mm.id = ?', [$messageId]);
        if ($m === null || $m['email'] === null || $m['email'] === '' || $this->mail === null || !$this->mail->ready()) {
            return;
        }
        $this->mail->send(['id' => 0, 'email' => $m['email']], '', 'Nouveau message — Espace adhérent MMMGCI',
            static fn (string $link): string => "Un nouveau message vous attend dans votre Espace adhérent : $link", '/espace/messages');
    }

    /**
     * Tâche planifiée : un seul e-mail par adhérent pour ses messages non envoyés (récents, non lus). Sans adresse ou sans e-mail configuré, le message reste dans l'Espace.
     * @return int nombre d'e-mails envoyés
     */
    public function mailPending(): int
    {
        $rows = $this->db->fetchAll('SELECT mm.member_id, b.email, MAX(mm.id) AS last_id FROM member_messages mm JOIN members b ON b.id = mm.member_id
            WHERE mm.mailed_at IS NULL AND mm.read_at IS NULL AND mm.created_at > (NOW() - INTERVAL 3 DAY) GROUP BY mm.member_id, b.email LIMIT 200');
        $sent = 0;
        foreach ($rows as $r) {
            if ($r['email'] !== null && $r['email'] !== '' && $this->mail !== null && $this->mail->ready()) {
                $this->mail->send(['id' => 0, 'email' => $r['email']], '', 'Nouveau message — Espace adhérent MMMGCI',
                    static fn (string $link): string => "Un nouveau message vous attend dans votre Espace adhérent : $link", '/espace/messages');
                $sent++;
            }
            $this->db->query('UPDATE member_messages SET mailed_at = NOW() WHERE member_id = ? AND mailed_at IS NULL', [(int) $r['member_id']]);
        }
        return $sent;
    }

    public function unread(int $memberId): int
    {
        return (int) $this->db->fetchValue('SELECT COUNT(*) FROM member_messages WHERE member_id = ? AND read_at IS NULL', [$memberId]);
    }

    /** @return list<array{text: string, link: string, at: string, unread: bool}> */
    public function list(int $memberId, int $page): array
    {
        $rows = $this->db->fetchAll('SELECT id, kind, subject_ref, label, link, read_at, created_at FROM member_messages WHERE member_id = ? ORDER BY id DESC LIMIT ' . self::PER_PAGE . ' OFFSET '
            . max(0, $page - 1) * self::PER_PAGE, [$memberId]);
        return array_map(static fn (array $r): array => ['text' => $r['kind'] === 'demande_avancee'
            ? sprintf(self::KINDS['demande_avancee'], (string) $r['subject_ref'], $r['label']) : sprintf(self::KINDS['correction_traitee'], $r['label'], ''),
            'link' => $r['link'], 'at' => $r['created_at'], 'unread' => $r['read_at'] === null, 'id' => (int) $r['id']], $rows);
    }

    /** @param list<array{id: int}> $shown */
    public function markRead(int $memberId, array $shown): void
    {
        foreach ($shown as $m) {
            $this->db->query('UPDATE member_messages SET read_at = NOW() WHERE id = ? AND member_id = ? AND read_at IS NULL', [$m['id'], $memberId]);
        }
    }
}
