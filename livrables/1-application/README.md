# liv1 — Application EscapeOps

**Type :** technique · **Responsable :** moi · **Validation :** enseignant référent

Application web de planning et d'exploitation. Elle couvre :
- la vitrine publique ;
- les réservations de groupe, les sessions et les game masters ;
- les incidents et le tableau de bord ;
- les règles contractuelles E5, E7 et E9 ;
- les extensions E10, E4 et E3 (après la v1.0.0).

## Critères de validation

| ✔ | Critère | Vérification | Résultat obtenu | Date | Preuve |
|---|---|---|---|---|---|
| ☑ | E5 : l'affectation d'un GM sur une session qui chevauche est refusée | Affecter le même GM à deux salles à 18 h | Refusé : « Affectation refusée (règle E5) : Nora Benali anime déjà « La Crypte de l'Archiviste » de 18 h 00 à 19 h 00. » (session 31, Cabinet 18 h 30–19 h 30) | 25/11/2026 | `captures/2026-11-25_R1_refus-chevauchement.png`, `starter-kit/tests/regles-e5.php` |
| ☑ | E5 : des créneaux jointifs sont acceptés | Affecter le GM à 18 h–19 h, puis à 19 h–20 h | Accepté : Nora affectée au Cabinet 18 h–19 h (session 39) puis à la Crypte 19 h–20 h (session 40) | 25/11/2026 | `captures/2026-11-25_R1_jointif-accepte.png`, `starter-kit/tests/regles-e5.php` |
| ☑ | E5 : le démarrage est refusé sans game master | Passer `EN_COURS` une session sans affectation | Bouton « Démarrer » désactivé sur la session 41 (« Prête », sans GM) avec la raison « Démarrage impossible : aucun game master n'est affecté. » | 25/11/2026 | `captures/2026-11-25_R1_demarrage-sans-gm.png` |
| ☑ | E7 : une annulation est `SANS_FRAIS` à ≥ 24 h, `TARDIVE` sinon | Annuler à 26 h, à 24 h pile et à 2 h du début | Dans l'application : session 42 annulée 26 h avant → « classée SANS FRAIS » ; session 34 annulée 3 h avant → « classée TARDIVE » ; le badge reste affiché dans « Réservations annulées ». 24 h pile, 23 h 59 min 59 s et changement d'heure : vérifiés par le test (24 h pile → `SANS_FRAIS`) | 25/11/2026 | `captures/2026-11-25_R2_*.png` (4), `starter-kit/tests/regles-e7.php` |
| ☑ | E9 : le badge `CONTROLE_A_PREVOIR` apparaît à 10 sessions terminées, puis se remet à zéro | Terminer la 10e session, puis enregistrer un contrôle | Laboratoire Interdit : 9/10 sans badge (9 terminées + 1 annulée non comptée) ; session 24 terminée → 10/10 et badge « Contrôle à prévoir » ; contrôle enregistré → 0/10, badge retiré | 25/11/2026 | `captures/2026-11-25_R3_*.png` (4), `starter-kit/tests/regles-e9.php` |
| ☑ | Les droits sont vérifiés côté serveur | Tenter une action de responsable avec un compte game master (attendu : 403) | Léa (game master) : GET /responsable/cockpit → 403, POST /responsable/sessions/27/etat → 403 ; anonyme → 303 vers /connexion | 11/12/2026 | T11 de `../4-recette-tests/RECETTE.md`, `../4-recette-tests/recette-http.sh` |
| ☑ | EV-THO-01 : à 10/10, le démarrage est refusé jusqu'au contrôle | Laboratoire à 10/10, démarrer une session prête, enregistrer un contrôle, redémarrer | Refus « Démarrage impossible (règle E9) : Le Laboratoire Interdit a 10 sessions terminées… » ; après le contrôle, la session démarre | 11/12/2026 | `captures/2026-12-11_Q2_*.jpg` (3), `starter-kit/tests/maintenance-bloquante.php` |
| ☑ | S6 : cockpit et déclaration d'incident | Ouvrir /responsable/cockpit ; déclarer un incident comme game master | Tuiles du jour, salles depuis `v_tableau_bord` avec compteur E9, sessions du jour ; incident enregistré (303), saisie invalide → 422, sans jeton → 403, équipement d'une autre salle refusé | 11/12/2026 | `captures/2026-12-11_S6_cockpit.jpg`, `captures/2026-12-11_S6_declarer-incident.jpg` |
| ☑ | X1 E10 : 2/3 = non prête, 3/3 = prête | Checklist de la session 27 par Nora, 2 points puis 3 | 2/3 : « la session reste « Prévue » » ; 3/3 : session « Prête » ; les deux checklists (nom, heure, valeurs) visibles sur la fiche du responsable ; « Marquer prête » désactivé sans checklist | 15/12/2026 | `starter-kit/tests/extensions.php`, `starter-kit/tests/extensions-bdd.php` (captures à prendre) |
| ☑ | X2 E4 : remise en état entre deux sessions d'une salle | Session Cabinet à J+2 19 h 40 puis 19 h 50 (session 31 jusqu'à 19 h 30, 20 min de remise) | 19 h 40 : 422 « Créneau refusé (règle E4) … début possible à partir de 19 h 50 » ; 19 h 50 : créée ; même contrôle au changement d'horaire | 15/12/2026 | `starter-kit/tests/extensions.php`, `starter-kit/tests/extensions-bdd.php` (captures à prendre) |
| ☑ | X3 E3 : groupe dans la fourchette de la salle, y compris à la modification | AO-LANTERNE (Cabinet 2 à 6) passée à 7 puis à 5 | 7 : « Groupe refusé (règle E3) : cette salle accueille de 2 à 6 joueurs. » ; 5 : « Réservation modifiée : 5 joueurs. » | 15/12/2026 | `starter-kit/tests/extensions.php`, `starter-kit/tests/extensions-bdd.php` (captures à prendre) |

## Preuves attendues par tâche

| Tâche | Preuve | Fichier(s) |
|---|---|---|
| S3 Vitrine | Capture de la vitrine alimentée par la base | `captures/…_S3_vitrine.png` |
| S4 Connexion et rôles | Capture de la connexion + capture d'un refus 403 | `captures/…_S4_*.png` |
| S5 Salles, sessions, réservations | Captures du parcours du responsable | `captures/…_S5_*.png` |
| S6 Tableau de bord et incidents | Capture du cockpit et du formulaire d'incident | `captures/2026-12-11_S6_cockpit.jpg`, `captures/2026-12-11_S6_declarer-incident.jpg` |
| R1 E5 | Tests `starter-kit/tests/regles-e5.php` + captures des refus HTML et API | `captures/2026-11-25_R1_*.png`, requête n° 12 de `../3-api/captures/2026-11-25_A1_journal-requetes.txt` |
| R2 E7 | Tests `starter-kit/tests/regles-e7.php` + captures à 26 h et à 3 h (la session de démo « dans 2 h » datait du seed de lundi) | `captures/2026-11-25_R2_*.png` |
| R3 E9 | Tests `starter-kit/tests/regles-e9.php` + captures 9/10, 10/10 avec badge, remise à zéro | `captures/2026-11-25_R3_*.png` |
| V4 Release | Lien de la release GitHub v1.0.0 | (lien ci-dessous) |

**Release v1.0.0 :** https://github.com/HaGotHem/Projet-Web-EscapeOps/releases/tag/v1.0.0

> Definition of Done : la fonctionnalité marche depuis le navigateur avec des données en base, la règle est contrôlée côté serveur, les cas accepté, refusé et limite sont testés, le message est clair, le code est commité et poussé.
