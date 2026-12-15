# Rapport de recette

**Projet :** EscapeOps — Les Archives Obscures  
**Version :** v1.0.0  
**Date :** vendredi 11 décembre 2026  
**Environnement :** Windows 11, PHP 8.5, MariaDB 13.0, base reconstruite (001 à 004 + seed) juste avant la recette  
**Rejouer :** `bash livrables/4-recette-tests/recette-http.sh` (site lancé, base neuve), puis `composer test` et `composer test-bdd` dans `starter-kit/`

Résultat du script HTTP le 11/12/2026 : **18 contrôles OK, 0 KO**.

| ID | Fonction / règle | Précondition | Action | Résultat attendu | Résultat obtenu | Statut |
|---|---|---|---|---|---|---|
| T01 | E5 conflit | Léa Martin anime la session 25 (Cabinet, 18 h–19 h) | Affecter Léa à la session 26 (Crypte, 18 h–19 h) | Refus avec message clair (HTML) / 422 (API) | « Affectation refusée (règle E5) : Léa Martin anime déjà « Le Cabinet des Ombres » de 18 h 00 à 19 h 00. » ; la 26 reste sans game master | ✅ |
| T02 | E5 jointif | Léa anime 18 h–19 h | Affecter Léa à la session 27 (19 h–20 h) | Accepté | « Game master affecté : Léa Martin. » | ✅ |
| T03 | E5 démarrage | Session 26 `PRETE` sans game master | Passer la session `EN_COURS` | Refus | « Démarrage impossible : aucun game master n'est affecté. » ; bouton « Démarrer » désactivé | ✅ |
| T04 | E7 sans frais | Réservation AO-ARCHIMED, session 34 dans 2 jours | Annuler la réservation | `SANS_FRAIS` enregistré et visible | Badge « Sans frais » sur la fiche session | ✅ |
| T05 | E7 limite | Session dans exactement 24 h | Annuler la réservation | `SANS_FRAIS` | Non rejouable à la main (la seconde passe pendant le clic). Vérifié par `tests/regles-e7.php` : 24 h pile → `SANS_FRAIS`, 23 h 59 → `TARDIVE` | ✅ |
| T06 | E7 tardive | Réservation AO-INSOMNIA, session 28 dans 1 à 2 h | Annuler la réservation | `TARDIVE` enregistré et visible | Badge « Tardive » sur la fiche session | ✅ |
| T07 | E9 seuil −1 | Laboratoire : 9 sessions terminées depuis le dernier contrôle | Afficher la salle | Pas de badge | 9/10, pas de badge | ✅ |
| T08 | E9 seuil | Laboratoire à 9, session 24 en cours | Terminer la session 24 | Badge `CONTROLE_A_PREVOIR` | 10/10, badge « Contrôle à prévoir » | ✅ |
| T09 | E9 remise à zéro | Badge affiché | Enregistrer un contrôle | Compteur à 0, badge retiré | « Contrôle enregistré : le compteur est revenu à 0/10 » ; 0/10, plus de badge | ✅ |
| T10 | E9 annulées | Laboratoire : 9 terminées + 1 annulée | Afficher la salle | Pas de badge | 9/10 : l'annulée est listée « non comptée » | ✅ |
| T11 | Droits | Connecté en game master (Léa) | GET /responsable/cockpit, POST /responsable/sessions/27/etat | 403 | 403 et 403 | ✅ |
| T12 | EV-THO-01 refus | Laboratoire à 10/10, session 37 `PRETE` avec game master (depuis E10 : Maxime valide d'abord sa checklist 3/3) | Démarrer la session 37 | Refus avec motif, session toujours `PRETE` | « Démarrage impossible (règle E9) : Le Laboratoire Interdit a 10 sessions terminées depuis son dernier contrôle. Un responsable doit enregistrer un contrôle de maintenance. » ; état `PRETE` | ✅ |
| T13 | EV-THO-01 déblocage | T12 puis contrôle enregistré (T09) | Démarrer la session 37 | Démarrage accepté | Session 37 `EN_COURS` | ✅ |
| T14 | E10 incomplète | Session 27 `PREVUE` (Crypte, 19 h), game master Nora | Cocher 2 points sur 3, valider | Session non prête | « Checklist enregistrée, mais incomplète : la session reste « Prévue » (règle E10). » ; checklist 2/3 listée avec Nora et l'heure | ✅ |
| T15 | E10 complète | T14 | Cocher les 3 points, valider | Session `PRETE` | « Checklist 3/3 enregistrée : la session est « Prête » (règle E10). » ; fiche du responsable : les deux checklists (2/3 puis 3/3) | ✅ |
| T16 | E10 contrôle serveur | Session 29 `PREVUE` sans checklist | Responsable : « Marquer prête » | Refus | Bouton désactivé : « Session non prête (règle E10) : aucun game master n'a encore validé la checklist d'ouverture. » ; POST direct refusé (test BDD) | ✅ |
| T17 | E4 refus | Session 31 (Cabinet, J+2 18 h 30–19 h 30, remise 20 min) | Créer une session Cabinet à J+2 19 h 40 | Refus (422) | « Créneau refusé (règle E4) : « Le Cabinet des Ombres » a une session de 18 h 30 à 19 h 30 et demande 20 min de remise en état… Début possible à partir de 19 h 50 » | ✅ |
| T18 | E4 limite | T17 | Créer la session à 19 h 50 (20 min pile) | Accepté | « Session créée : elle est « Prévue ». » | ✅ |
| T19 | E4 modification | Session déplacée sur la fiche session | « Changer l'horaire » trop près d'une session de la même salle, puis dans une autre salle à la même heure | Refus, puis accord | Même message E4 ; une autre salle n'est pas concernée (test BDD) | ✅ |
| T20 | E3 dépassement | Réservation AO-LANTERNE (session 29, Cabinet 2 à 6) | Responsable : nombre de joueurs à 7 | Refus, rien ne change | « Groupe refusé (règle E3) : cette salle accueille de 2 à 6 joueurs. » | ✅ |
| T21 | E3 borne | T20 | Nombre de joueurs à 5, puis 6 | Accepté | « Réservation modifiée : 5 joueurs. » ; bornes 2 et 6 acceptées (tests) | ✅ |

Captures : `livrables/1-application/captures/` (2025-11-25_R1…R3 pour E5, E7, E9 ; 2026-12-11_Q2_refus-demarrage-10-sur-10, 2026-12-11_Q2_salle-bloquee-10-sur-10, 2026-12-11_Q2_demarrage-apres-controle pour T12 et T13).

## Tests automatisés (11/12/2026, extensions le 15/12/2026)

| Commande | Fichier | Résultat |
|---|---|---|
| `composer test` | `tests/http-input.php` | 4 scénarios verts |
| | `tests/regles-s4-s5.php` | 246 vérifications vertes |
| | `tests/regles-e5.php` | 7 vérifications vertes |
| | `tests/regles-e7.php` | 11 vérifications vertes |
| | `tests/regles-e9.php` | 21 vérifications vertes (dont EV-THO-01 et INC-THO-01) |
| | `tests/saisie-incident.php` | 22 vérifications vertes |
| | `tests/extensions.php` | 35 vérifications vertes (E3, E4, E10) |
| `composer test-bdd` (vraie base, transaction annulée) | `tests/sql-avance.php` | 56 vérifications vertes (vues, procédure, trigger, cockpit) |
| | `tests/maintenance-bloquante.php` | 15 vérifications vertes (EV-THO-01 et INC-THO-01) |
| | `tests/extensions-bdd.php` | 33 vérifications vertes (E4 création et modification, E10 checklist, E3 modification) |

## Tests des règles contractuelles

### Règle 1 — E5 « Un game master ne peut pas se dédoubler »
- cas nominal : T02 (créneaux jointifs acceptés)
- cas de refus : T01 (chevauchement), T03 (démarrage sans GM)
- cas limite : T02 (fin de l'un = début de l'autre)

### Règle 2 — E7 « Annuler au bon moment »
- cas nominal : T04 (2 jours → `SANS_FRAIS`)
- cas de refus : T06 (2 h → `TARDIVE`)
- cas limite : T05 (24 h pile → `SANS_FRAIS`)

### Règle 3 — E9 « Maintenance préventive après dix parties »
- cas nominal : T08 (10e session → badge)
- cas de refus : T07 (9 sessions → pas de badge), T12 (démarrage refusé à 10/10)
- cas limite : T09 (remise à zéro), T10 (annulées ignorées), T13 (déblocage)

## Sécurité et sauvegarde (V2)

| Contrôle | Méthode | Résultat obtenu | Statut |
|---|---|---|---|
| Mots de passe hachés | `SELECT LEFT(mdp_hash, 7) FROM utilisateur` | 7 comptes sur 7 en bcrypt (`$2y$10$`), aucun mot de passe en clair ; vérification par `password_verify()` | ✅ |
| Jeton CSRF sur les formulaires | POST sans jeton sur /connexion et /incidents | 403 et 403 ; tous les formulaires portent un champ `csrf` | ✅ |
| Droits côté serveur | T11, page responsable sans connexion | 403 (game master), 303 vers /connexion (anonyme) | ✅ |
| API protégée | GET /api/incidents sans authentification, puis avec un mauvais mot de passe | 401 et 401 (JSON) | ✅ |
| Requêtes SQL | Relecture des repositories | Toutes les valeurs passent par des paramètres liés (Medoo / PDO), aucune concaténation de saisie | ✅ |
| Échappement HTML | Relecture des templates | Toute donnée affichée passe par `Html::e()` (`htmlspecialchars`) | ✅ |
| Aucun secret dans le dépôt | `git ls-files`, `.gitignore`, `git log --all -- starter-kit/.env` | `.env` ignoré et jamais commité ; seul `.env.example` (sans mot de passe) est suivi | ✅ |
| Mode production | `APP_ENV=prod APP_DEBUG=false` | Menu debug absent, `POST /debug/connexion` → 404, aucune trace d'erreur affichée. Défaut corrigé pendant la recette : sous `php -S`, une variable d'environnement réelle était écrasée par le `.env` (`config/settings.php` lit maintenant `getenv()` en premier) | ✅ |
| Sauvegarde | `mariadb-dump --routines --triggers --single-transaction escapeops > escapeops-2026-12-11.sql` | Dump de 32 Ko, procédure et trigger inclus | ✅ |
| Restauration | Import du dump dans une base neuve `escapeops_restore`, comparaison, tests, puis T01 | Mêmes comptes de lignes (7 utilisateurs, 37 sessions, 30 réservations, 3 incidents, 3 historiques, 4 contrôles), 2 vues, 1 procédure, 1 trigger ; `composer test-bdd` vert sur la copie ; T01 rejoué sur un serveur branché sur la copie : refus E5 | ✅ |

Commandes (PowerShell, dans `starter-kit/`) :

```powershell
& "C:\Program Files\MariaDB 13.0\bin\mariadb-dump.exe" -u root -p --routines --triggers --single-transaction --default-character-set=utf8mb4 escapeops --result-file=escapeops-sauvegarde.sql
& "C:\Program Files\MariaDB 13.0\bin\mariadb.exe" -u root -p --default-character-set=utf8mb4 -e "CREATE DATABASE escapeops_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; USE escapeops_restore; SOURCE escapeops-sauvegarde.sql;"
$env:DB_NAME = "escapeops_restore"; php tests/sql-avance.php; Remove-Item Env:DB_NAME
```

## Non-régression après évolution

Évolution EV-THO-01 ([AstrowareConception/BTS2-projets-web#9](https://github.com/AstrowareConception/BTS2-projets-web/issues/9)) : une salle à `CONTROLE_A_PREVOIR` ne démarre plus de session (`PRETE → EN_COURS` refusé) tant qu'un responsable n'a pas enregistré de contrôle. Commit `8eba23f`.

Tests ajoutés : 9/10 → démarrage autorisé, 10/10 et 11/10 → refus avec le nom de la salle et le compteur, contrôle → autorisé, 9 terminées + 1 annulée → autorisé, compteur propre à chaque salle, session refusée toujours `PRETE`, bouton désactivé avec le même motif (`tests/regles-e9.php`, `tests/maintenance-bloquante.php`).

Tests rejoués après l'évolution : `composer test` et `composer test-bdd` (tous verts), puis T01 à T13 en HTTP (tous OK). E5 reste prioritaire sur le nouveau refus (T03), E7 n'est pas touchée (T04 à T06).

## Non-régression après incident

Incident INC-THO-01 ([AstrowareConception/BTS2-projets-web#14](https://github.com/AstrowareConception/BTS2-projets-web/issues/14)) : le compteur E9 comparait l'heure de fin **prévue** au dernier contrôle (détail dans [RAPPORT_INCIDENT.md](../6-documentation/RAPPORT_INCIDENT.md)).

Tests ajoutés : partie finie en retard après un contrôle → comptée ; partie démarrée en avance et finie avant un contrôle → non comptée ; sans historique, on garde l'heure prévue ; procédure SQL et calcul PHP donnent le même compteur. Les deux premiers tests échouaient avant le correctif.

Tests rejoués : `composer test`, `composer test-bdd`, T07 à T13.

## Anomalies connues

| Anomalie | Impact | Suite |
|---|---|---|
| T05 (24 h pile) n'est pas rejouable à la main | Aucun : couvert par un test unitaire | — |
| Le démarrage d'une session n'est pas limité dans le temps (on peut démarrer avant l'heure prévue) | Faible : choix d'exploitation, le responsable décide. C'est ce qui permettait l'un des deux cas de l'incident, désormais compté correctement | À discuter avec le client |
| Les dates du seed sont relatives à l'import | Il faut rejouer le seed le matin de la démo | Documenté dans le README |
| Pas de pagination de l'historique des contrôles ni des incidents | Aucun à l'échelle d'un escape game de 3 salles | — |
