# liv2 — Base de données et objets SQL avancés

**Type :** technique · **Responsable :** moi · **Validation :** enseignant référent

Le livrable comprend :
- le schéma et les données fictives ;
- 2 vues, 1 procédure stockée et 1 trigger ;
- le tout versionné dans Git et reconstructible ([docs/27-sql-avance-dans-le-projet.md](../../docs/27-sql-avance-dans-le-projet.md)).

## Critères de validation

| ✔ | Critère | Vérification | Résultat obtenu | Date | Preuve |
|---|---|---|---|---|---|
| ☑ | La base se reconstruit sur une base neuve | Exécuter les scripts versionnés sur une base vide | 001 à 004 + seed importés sans erreur sur une base vide ; `composer test-bdd` vert (56 + 15 vérifications) | 11/12/2026 | `starter-kit/database/README.md`, CI |
| ☑ | Deux vues sont lues depuis PHP | Afficher le planning et le tableau de bord | `v_planning` lue par `SessionRepository` (planning, fiche session) ; `v_tableau_bord` lue par `SalleRepository::tableauDeBord()` pour le cockpit | 11/12/2026 | `../1-application/captures/2026-12-11_S6_cockpit.jpg` |
| ☑ | La procédure stockée est appelée depuis un repository | Afficher le bilan par salle (compteur E9) | `SalleRepository::bilan()` appelle `sp_bilan_salle` : fiche salle, cockpit et blocage EV-THO-01. Corrigée pour INC-THO-01 (fin réelle) | 11/12/2026 | `tests/sql-avance.php`, `tests/maintenance-bloquante.php` |
| ☑ | Le trigger métier se déclenche | Changer l'état d'une session et lire l'historique | Une ligne par changement d'état, rien sinon ; l'historique sert aussi au compteur E9 (date réelle de fin) | 11/12/2026 | `tests/sql-avance.php` |

## Objets SQL prévus

| Objet | Rôle | Script | Utilisé dans (repository / page) |
|---|---|---|---|
| Vue planning | Sessions à venir par salle | `database/advanced.sql` | |
| Vue tableau de bord | Prochaines sessions, incidents ouverts, disponibilité | `database/advanced.sql` | |
| Procédure bilan par salle | Compteur E9 depuis le dernier contrôle | `database/advanced.sql` | |
| Trigger historique | Trace chaque transition d'état de session | `database/advanced.sql` | |

## Ordre de reconstruction

1. `database/schema.sql`
2. `database/seed.sql`
3. `database/advanced.sql`

## Preuves attendues par tâche

| Tâche | Preuve |
|---|---|
| S2 Schéma et données fictives | `database/schema.sql`, `database/seed.sql` + capture de la base reconstruite |
| Q1 Vues, procédure, trigger | `database/advanced.sql` + capture du test de reconstruction + captures d'utilisation depuis PHP |
