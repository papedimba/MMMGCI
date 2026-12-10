-- L15 : e-mail « un message vous attend » envoyé par la tâche planifiée (jamais dans la transaction qui crée le message).
ALTER TABLE member_messages ADD COLUMN mailed_at TIMESTAMP NULL AFTER read_at;
