# L15 Espace adhérent — décisions et reports

Plan : `2026-11-28-l15-espace-adherent.md`. Exécuté en partie : tâches 1 à 4 avec relectures adverses (corrigées), tâche 5 et lecture des tâches 6, 7 et 10 faites directement, sans relecteur indépendant (le commanditaire a demandé d'arrêter le circuit à sous-agents, trop coûteux en jetons).

## Décisions (mes choix, non validés)
- Comptes ouverts explicitement par le personnel (pas à la validation de l'adhésion) ; date de naissance exigée ; code d'activation de 12 caractères, 14 jours par défaut.
- Identifiants de connexion : numéro de membre, téléphone ou e-mail ; clé de limitation = forme canonique commune à la recherche (une clé par type d'identifiant ; au plus 15 essais par compte, IP et fenêtre, sous le plafond de 20 par IP).
- Verrou `GET_LOCK` par IP autour des vérifications de secret (connexion adhérent, connexion et changement de mot de passe du personnel) : essais d'une même IP traités l'un après l'autre.
- Migration `0028` : `DROP CONSTRAINT` (MariaDB, MySQL ≥ 8.0.19). À vérifier chez l'hébergeur ; migration de rattrapage seulement si MySQL 8.0.16–8.0.18.
- Reçu adhérent sans nom d'encaisseur ni motif d'annulation ; « à jour » jamais affiché sans règle L6 validée.
- Correction acceptée : appliquée par `MemberService::update` ; la ligne d'audit L5 `member.updated` garde avant/après (exception héritée).

## Questions pour les instances
C38 (demande en ligne), table statut → accès (`ancien_marin`, suspendus en lecture seule), champs corrigeables et justificatifs, comptes d'ayants droit, SMS, conservation ; **gouvernance des codes** : qui imprime la lettre peut activer le compte à la place du membre ou en garder une copie.

## Ajouts de fin de lot (faits directement)
`MemberSocialService` (pièces de l'adhérent : sur SA demande « pièces demandées » seulement, 5 fichiers au plus par envoi, 20 par demande ; dépôt en ligne derrière le réglage, 3 ouvertes au plus), messages `demande_avancee` créés dans la transaction de L7 (`tellMember`), e-mail par la tâche `espace.mail_messages` (migration 0030).

## Reports (non faits)
Contrôle visuel Playwright/Taste de l'Espace ; relecture indépendante des tâches 5 à 8 ; essai réel de l'e-mail ; mineurs des revues des tâches 2 à 4 ; délai d'attente du verrou de connexion (10 s, 3 à 5 s conseillé sur hébergement mutualisé).
